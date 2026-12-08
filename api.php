<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json');

const DOCTORS = ['Doctor A - General Physician', 'Doctor B - Cardiologist', 'Doctor C - Dermatologist'];
const TIMES = ['10:00 AM', '11:00 AM', '12:00 PM', '05:00 PM', '06:00 PM'];

function reply(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(['error' => 'POST only'], 405);

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) reply(['error' => 'Invalid request'], 400);
$get = fn(string $k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
$tokens = array_slice(array_values(array_filter((array)($in['tokens'] ?? []), 'is_string')), 0, 50);

try {
    $db = db();
    switch ($get('action')) {
        case 'book':
            [$name, $phone, $doctor, $date, $time] = array_map($get, ['name', 'phone', 'doctor', 'date', 'time']);
            if ($name === '' || strlen($name) > 100) reply(['error' => 'Please enter a valid name.'], 400);
            if (!preg_match('/^[0-9+\- ]{10,15}$/', $phone)) reply(['error' => 'Please enter a valid phone number.'], 400);
            if (!in_array($doctor, DOCTORS, true) || !in_array($time, TIMES, true)) reply(['error' => 'Please select doctor and time.'], 400);
            $d = DateTime::createFromFormat('Y-m-d h:i A', "$date $time");
            if (!$d || $d->format('Y-m-d') !== $date) reply(['error' => 'Invalid date.'], 400);
            if ($d < new DateTime()) reply(['error' => 'This time has passed. Please choose another.'], 400);

            $token = bin2hex(random_bytes(16));
            try {
                $db->prepare('INSERT INTO appointments (name, phone, doctor, date, time, token) VALUES (?,?,?,?,?,?)')
                   ->execute([$name, $phone, $doctor, $date, $time, $token]);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) === 19) reply(['error' => 'This slot is already booked.'], 409);
                throw $e;
            }
            reply(['token' => $token]);

        case 'mine': // patient sees only bookings whose secret token they hold
            if (!$tokens) reply(['appointments' => []]);
            $marks = implode(',', array_fill(0, count($tokens), '?'));
            $q = $db->prepare("SELECT name, doctor, date, time, token FROM appointments WHERE token IN ($marks) ORDER BY date, id");
            $q->execute($tokens);
            reply(['appointments' => $q->fetchAll(PDO::FETCH_ASSOC)]);

        case 'cancel':
            $db->prepare('DELETE FROM appointments WHERE token = ?')->execute([$get('token')]);
            reply(['ok' => true]);

        default:
            reply(['error' => 'Unknown action'], 400);
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    reply(['error' => 'Server error. Please try again.'], 500);
}
