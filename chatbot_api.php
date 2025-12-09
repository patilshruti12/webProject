<?php
// chatbot_api.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$data = json_decode(file_get_contents("php://input"), true);
$userMessage = $data["message"] ?? "";

if (empty($userMessage)) {
    echo json_encode(["reply" => "Please type something 🙂"]);
    exit;
}

// ---- Simple Mock AI Response (for testing) ----
$keywords = strtolower($userMessage);

if (strpos($keywords, "hello") !== false) {
    $reply = "Hey there! 👋 How are you feeling today?";
} elseif (strpos($keywords, "period") !== false) {
    $reply = "Make sure to stay hydrated and rest well 🌸. Do you want health tips for your period days?";
} elseif (strpos($keywords, "hobby") !== false) {
    $reply = "Nice! I can show you videos, music, or gifs related to your hobby 🎶✨";
} elseif (strpos($keywords, "bye") !== false) {
    $reply = "Goodbye! Take care 💖";
} else {
    $reply = "Sorry, AI is not responding right now. Try again in a few moments 🕓.";
}

echo json_encode(["reply" => $reply]);
?>
