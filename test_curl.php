<?php
$url = "https://api.openai.com/v1/models";
$apiKey = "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
"; // 🔑 your actual key

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $apiKey"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);

if (curl_errno($ch)) {
    echo "❌ cURL Error: " . curl_error($ch);
} else {
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($status == 200) {
        echo "✅ Successfully connected to OpenAI API!";
    } else {
        echo "⚠️ HTTP Error $status — " . $response;
    }
}
curl_close($ch);
?>
