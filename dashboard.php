<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}



$user = $_SESSION['user'];
$userId = $user['id'];
$name = htmlspecialchars($user['name']);
$height = htmlspecialchars($user['height']);
$weight = htmlspecialchars($user['weight']);
$age = htmlspecialchars($user['age']);
$cycleLength = htmlspecialchars($user['cycle_length']);
$periodDuration = htmlspecialchars($user['period_duration']);
$lastPeriodDate = htmlspecialchars($user['last_period_date']);

// Calculate BMI
$bmi = ($height > 0) ? round($weight / (($height / 100) * ($height / 100)), 1) : 0;
$bmiCategory = ($bmi < 18.5) ? "Underweight" : (($bmi < 24.9) ? "Normal" : (($bmi < 29.9) ? "Overweight" : "Obese"));

// Calculate Next Period
$nextPeriodDate = date('Y-m-d', strtotime($lastPeriodDate . " + $cycleLength days"));
$today = date('Y-m-d');
$daysUntilNext = max(0, round((strtotime($nextPeriodDate) - strtotime($today)) / (60 * 60 * 24)));

// Get Previous Period History
$query = "SELECT period_date, cycle_length FROM period_history WHERE user_id = ? ORDER BY period_date DESC LIMIT 6";
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Prepare failed: (" . $conn->errno . ") " . $conn->error);
}

$stmt->bind_param("i", $userId); // Correct variable
$stmt->execute();
$result = $stmt->get_result();

$periodLabels = [];
$periodDurations = [];

while ($row = $result->fetch_assoc()) {
    $periodLabels[] = $row['period_date'];
    $periodDurations[] = $row['cycle_length'];
}

// Reverse to oldest → newest
$periodLabels = array_reverse($periodLabels);
$periodDurations = array_reverse($periodDurations);
//adding previos period
if (isset($_POST['add_period'])) {
    $period_date = $_POST['period_date'];
    $cycle_length = (int)$_POST['cycle_length'];

    $insertQuery = "INSERT INTO period_history (user_id, period_date, cycle_length) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insertQuery);
    if ($stmt) {
        $stmt->bind_param("isi", $userId, $period_date, $cycle_length);
        if ($stmt->execute()) {
            echo "<script>alert('✅ Period added successfully!'); window.location.href='dashboard.php';</script>";
            exit;
        } else {
            echo "<script>alert('❌ Failed to add period!');</script>";
        }
    } else {
        echo "<script>alert('❌ Prepare failed: " . $conn->error . "');</script>";
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo $name; ?></title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
   
</head>

<body>


<div id="dashboard" class="dashboard container">

    <!-- Top Navigation -->
    <div class="top-nav">
        <div class="user-info">
            <div class="user-avatar" id="userAvatar">💕</div>
            <div class="user-details">
                <h3 id="userName"><?php echo $name; ?></h3>
                <p id="userStatus">Cycle tracking active</p>
            </div>
        </div>
        <div class="nav-actions">
            <button class="icon-btn" onclick="openApiSettings()" title="AI Settings">⚙️</button>
            <button class="icon-btn" onclick="location.reload()" title="Refresh">🔄</button>
            <button class="icon-btn" onclick="exportToExcel()" title="Export to Excel">📥</button>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <!-- Dashboard Grid -->
    <div class="dashboard-grid">

        <!-- BMI Card -->
<div class="card bmi-card">
    <div class="card-header">
        <h3><span class="card-icon">⚖️</span> BMI Health Report</h3>
        <span class="card-badge"><?php echo $bmiCategory; ?></span>
    </div>

    <div class="bmi-display">
        <div class="bmi-value"><?php echo $bmi; ?></div>
        <div class="bmi-category"><?php echo $bmiCategory; ?></div>
        <div class="bmi-subtitle">Body Mass Index</div>
    </div>

    <!-- ✅ BMI Details -->
    <div class="bmi-details">
        <div class="bmi-detail-item">
            <div class="label">Height</div>
            <div class="value"><?php echo $height; ?> cm</div>
        </div>
        <div class="bmi-detail-item">
            <div class="label">Weight</div>
            <div class="value"><?php echo $weight; ?> kg</div>
        </div>
        <div class="bmi-detail-item">
            <div class="label">Ideal Weight</div>
            <div class="value">
                <?php 
                    $idealWeight = round(22 * (($height / 100) * ($height / 100)), 1);
                    echo $idealWeight . " kg";
                ?>
            </div>
        </div>
        <div class="bmi-detail-item">
            <div class="label">Weight Status</div>
            <div class="value"><?php echo $bmiCategory; ?></div>
        </div>
    </div>

    <!-- ✅ BMI Chart Range -->
    <div class="bmi-chart">
        <div class="bmi-range underweight">
            <div class="color-box"></div>
            <div>Underweight: &lt; 18.5</div>
        </div>
        <div class="bmi-range normal">
            <div class="color-box"></div>
            <div>Normal: 18.5 - 24.9</div>
        </div>
        <div class="bmi-range overweight">
            <div class="color-box"></div>
            <div>Overweight: 25 - 29.9</div>
        </div>
        <div class="bmi-range obese">
            <div class="color-box"></div>
            <div>Obese: ≥ 30</div>
        </div>
        
    </div>

<!-- Water Reminder Notification -->
<!-- Water Reminder & Level Tracker Card -->
<div class="card water-card">
    <div class="card-header">
        <h3>💧 Water Tracker</h3>
        <span class="card-badge">Stay Hydrated!</span>
    </div>
    <div class="water-body">
        <p>Set reminders and track your water intake.</p>
        
        <div class="water-controls">
            <input type="number" id="waterInterval" placeholder="Interval (minutes)" min="1">
            <button onclick="startWaterReminder()">Start Reminder</button>
            <button onclick="stopWaterReminder()">Stop Reminder</button>
        </div>

        <div class="water-level-container">
            <h4>Daily Water Intake: <span id="waterLevel">0</span>/8 glasses</h4>
            <div class="water-bar">
                <div class="water-fill" id="waterFill"></div>
            </div>
            <button onclick="addWater()">💧 Drink a Glass</button>
        </div>
    </div>
</div>
    </div>

        <!-- Cycle Info -->
        <div class="card cycle-card">
            <div class="card-header">
                <h3><span class="card-icon">📊</span> Aapka Cycle Dashboard</h3>
                 <span class="card-badge">Live Tracking</span>
            </div>
            <div class="cycle-visual">
                <div class="cycle-circle">
                    <div class="day">
                        <?php 
                            $cycleDay = (strtotime($today) - strtotime($lastPeriodDate)) / (60 * 60 * 24) + 1;
                            echo ($cycleDay > $cycleLength) ? 1 : $cycleDay;
                            // Determine current phase
if ($cycleDay <= 5) {
    $currentPhase = "Menstrual Phase 🩸";
} elseif ($cycleDay <= 13) {
    $currentPhase = "Follicular Phase 🌱";
} elseif ($cycleDay == 14) {
    $currentPhase = "Ovulation Phase 💧";
} elseif ($cycleDay <= $cycleLength) {
    $currentPhase = "Luteal Phase 🌙";
} else {
    $currentPhase = "Menstrual Phase 🩸"; // reset for next cycle
}

                        ?>
                    </div>
                    <div class="label">Cycle Day</div>
                </div>
            
           <!-- <div class="cycle-details">
                 <p><strong>Last Period:</strong> </p>
                <p><strong>Next Period:</strong> </p>
                <p><strong>Cycle Length:</strong> days</p>
                <p><strong>Duration:</strong>  days</p> 
                
            </div>-->
            <div class="cycle-details">
                        <div class="detail-item">
                            <div class="label">Last Period</div>
                            <div class="value" id="lastPeriodDisplay"><?php echo $lastPeriodDate; ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="label">Next Period</div>
                            <div class="value" id="nextPeriodDisplay"><?php echo $nextPeriodDate; ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="label">Cycle Length</div>
                            <div class="value" id="cycleLengthDisplay"> <?php echo $cycleLength; ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="label">Current Phase</div>
                            <div class="value" id="currentPhaseDisplay"><?php echo $currentPhase ; ?></div>
                        </div>
                    </div>
                </div>

                <div class="phase-timeline">
                    <div class="phase-item" id="phase1">
                        <div class="icon">🩸</div>
                        <div class="name">Menstrual</div>
                        <div class="days">Day 1-5</div>
                    </div>
                    <div class="phase-item" id="phase2">
                        <div class="icon">🌱</div>
                        <div class="name">Follicular</div>
                        <div class="days">Day 6-13</div>
                    </div>
                    <div class="phase-item" id="phase3">
                        <div class="icon">✨</div>
                        <div class="name">Ovulation</div>
                        <div class="days">Day 14-16</div>
                    </div>
                    <div class="phase-item" id="phase4">
                        <div class="icon">🌙</div>
                        <div class="name">Luteal</div>
                        <div class="days">Day 17-28</div>
                    </div>
                </div>
                <br>
                        <div class="card mini-calendar-card">
    <div class="card-header">
        <h3>📅 Period  Calendar</h3>
    </div>
    <div class="mini-calendar" id="miniCalendar"></div>
</div>
        </div>

    
     <!-- Period History Chart -->
<div class="card stats-card">
    <div class="card-header">
        <h3><span class="card-icon">📅</span> Period History</h3>
        <span class="card-badge">Overview</span>
    </div>

    <div class="chart-container" style="position: relative; height:250px; width:100%;">
        <canvas id="periodChart"></canvas>
    </div>
</div>
<!-- Add Previous Period -->
<div class="card stats-card">
    <div class="card-header">
        <h3><span class="card-icon">➕</span> Add Previous Period</h3>
    </div>
    <form method="POST" action="">
        <div class="form-group">
            <label for="period_date">Start Date:</label>
            <input type="date" name="period_date" id="period_date" required>
        </div>
        <div class="form-group">
            <label for="cycle_length">Duration (days):</label>
            <input type="number" name="cycle_length" id="cycle_length" min="1" max="15" required>
        </div>
        <button type="submit" name="add_period" class="btn-primary">Add Period</button>
    </form>
</div>


        <!-- Stats -->
        <div class="card stats-card">
            <div class="card-header">
                <h3><span class="card-icon">📈</span> Statistics</h3>
            </div>
            <div class="stat-box">
                <h4>Next Period In</h4>
                <div class="big-number"><?php echo $daysUntilNext; ?></div>
                <div class="subtitle">days remaining</div>
            </div>
        </div>

        <!-- AI Chat -->
 <div class="card symptoms-card">
                <div class="card-header">
                    <h3><span class="card-icon">💊</span> Symptoms Tracker</h3>
                    <span class="card-badge" id="symptomCount">0 Selected</span>
                </div>

                <div class="symptoms-grid">
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Cramps')">
                        <span class="emoji">😰</span>
                        <span>Cramps</span>
                    </button>
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Headache')">
                        <span class="emoji">🤕</span>
                        <span>Headache</span>
                    </button>
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Mood Swings')">
                        <span class="emoji">😫</span>
                        <span>Mood Swings</span>
                    </button>
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Fatigue')">
                        <span class="emoji">😩</span>
                        <span>Fatigue</span>
                    </button>
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Nausea')">
                        <span class="emoji">🤢</span>
                        <span>Nausea</span>
                    </button>
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Back Pain')">
                        <span class="emoji">😔</span>
                        <span>Back Pain</span>
                    </button>
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Bloating')">
                        <span class="emoji">😣</span>
                        <span>Bloating</span>
                    </button>
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Cravings')">
                        <span class="emoji">🍫</span>
                        <span>Cravings</span>
                    </button>
                    <button class="symptom-btn" onclick="toggleSymptom(this, 'Acne')">
                        <span class="emoji">😖</span>
                        <span>Acne</span>
                    </button>
                </div>

                <button class="analyze-btn" onclick="analyzeSymptoms()">Analyze Karein 🔍</button>
            </div>
                <div class="card tips-card">
                <div class="card-header">
                    <h3><span class="card-icon">💡</span> Personalized Tips</h3>
                </div>

                <div class="tips-container" id="tipsContainer">
                    <div class="tip-item">
                        <div class="icon">💧</div>
                        <div class="text">Roz kam se kam 8-10 glass paani piyein hydrated rehne ke liye</div>
                    </div>
                    <div class="tip-item">
                        <div class="icon">🧘‍♀️</div>
                        <div class="text">Light yoga aur stretching exercises cramps ko kam karte hain</div>
                    </div>
                    <div class="tip-item">
                        <div class="icon">🥗</div>
                        <div class="text">Iron-rich foods jaise palak, dates aur pomegranate khayein</div>
                    </div>
                    <div class="tip-item">
                        <div class="icon">😴</div>
                        <div class="text">7-8 ghante ki quality sleep bahut zaroori hai</div>
                    </div>
                </div>
            </div>
<div class="card hobby-card">
    <div class="card-header">
        <h3>🎯 Select Your Hobby</h3>
    </div>
    <div class="hobby-selector">
        <select id="hobbySelect" onchange="showHobbyGif()">
            <option value="">-- Choose a hobby --</option>
            <option value="music">Music 🎵</option>
            <option value="gaming">Gaming 🎮</option>
            <option value="fitness">Fitness 🏋️‍♀️</option>
            <option value="cooking">Cooking 🍳</option>
            <option value="coding">Coding 💻</option>
        </select>
        <button onclick="setVideo()">Play Video</button>
    </div>
    <br>
    <div id="hobbyGifContainer" class="hobby-gif"></div>
</div>

<div class="card video-card">
    <div class="card-header">
        <h3>🎬 Hobby Video</h3>
    </div>
    <div class="video-container">
        <iframe id="hobbyVideo" width="100%" height="315" 
                src="" 
                title="Hobby Video" frameborder="0" 
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                allowfullscreen>
        </iframe>
    </div>
</div>


        
</div>


    </div>
</div>


<!-- 💬 Chatbot Floating Button -->
<div id="chatToggleBtn" class="chat-toggle">💬</div>

<!-- 💡 Chatbot Box -->
<div id="chatBox" class="chat-box hidden">
    <div class="chat-header">🤖 FemCare AI Assistant</div>
    <div id="chatMessages" class="chat-messages">
        <div class="message ai">Namaste Kala 🌸! How can I help you today?</div>
    </div>
    <div class="chat-input-area">
        <input type="text" id="chatInput" placeholder="Type your message..." />
        <button onclick="sendMessage()">Send</button>
    </div>
</div>

<style>
/* --- Chatbot Button --- */
.chat-toggle {
    position: fixed;
    bottom: 25px;
    right: 25px;
    background-color: #ff4f81;
    color: white;
    font-size: 22px;
    padding: 12px 15px;
    border-radius: 50%;
    cursor: pointer;
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    transition: transform 0.2s ease, background-color 0.3s ease;
    z-index: 9999;
}
.chat-toggle:hover { transform: scale(1.1); background-color: #e6396d; }

/* --- Chatbox --- */
.chat-box {
    position: fixed;
    bottom: 85px;
    right: 25px;
    width: 330px;
    height: 420px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.25);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    opacity: 1;
    transition: all 0.3s ease-in-out;
    z-index: 9998;
}
.hidden {
    opacity: 0;
    transform: scale(0.9);
    pointer-events: none;
}

.chat-header {
    background-color: #ff4f81;
    color: white;
    padding: 10px;
    text-align: center;
    font-weight: bold;
}

.chat-messages {
    flex-grow: 1;
    padding: 10px;
    overflow-y: auto;
    background-color: #fafafa;
    display: flex;
    flex-direction: column;
}

.message {
    margin: 6px 0;
    padding: 8px 12px;
    border-radius: 10px;
    max-width: 75%;
}
.message.user {
    background-color: #ffdde4;
    align-self: flex-end;
}
.message.ai {
    background-color: #e0e0e0;
    align-self: flex-start;
}

.chat-input-area {
    display: flex;
    padding: 8px;
    background-color: #fff;
}
.chat-input-area input {
    flex: 1;
    padding: 8px;
    border-radius: 8px;
    border: 1px solid #ccc;
}
.chat-input-area button {
    margin-left: 8px;
    padding: 8px 12px;
    border: none;
    background-color: #ff4f81;
    color: white;
    border-radius: 8px;
    cursor: pointer;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const chatBox = document.getElementById('chatBox');
    const chatToggleBtn = document.getElementById('chatToggleBtn');

    if (chatToggleBtn && chatBox) {
        chatToggleBtn.addEventListener('click', () => {
            chatBox.classList.toggle('hidden');
        });
    }

    window.sendMessage = function() {
        const input = document.getElementById('chatInput');
        const message = input.value.trim();
        if (!message) return;

        const chatMessages = document.getElementById('chatMessages');
        const userDiv = document.createElement('div');
        userDiv.className = 'message user';
        userDiv.textContent = message;
        chatMessages.appendChild(userDiv);
        input.value = '';
        chatMessages.scrollTop = chatMessages.scrollHeight;

        const aiTyping = document.createElement('div');
        aiTyping.className = 'message ai';
        aiTyping.textContent = "⏳ Thinking...";
        chatMessages.appendChild(aiTyping);
        chatMessages.scrollTop = chatMessages.scrollHeight;

        // Send to backend (optional API)
        fetch("chatbot_api.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ message })
})

        .then(res => res.json())
        .then(data => {
            aiTyping.remove();
            const aiDiv = document.createElement('div');
            aiDiv.className = 'message ai';
            aiDiv.textContent = data.reply;
            chatMessages.appendChild(aiDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        })
        .catch(() => {
            aiTyping.textContent = "⚠️ Error connecting to AI server.";
        });
    };
});
</script>


<!-- Include Chart.js once -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// ====== 1️⃣ Chart.js - Period History ======
const ctx = document.getElementById('periodChart').getContext('2d');
const periodLabels = <?php echo json_encode($periodLabels); ?>;
const periodDurations = <?php echo json_encode($periodDurations); ?>;

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: periodLabels,
        datasets: [{
            label: 'Period Duration (days)',
            data: periodDurations,
            borderWidth: 2,
            backgroundColor: 'rgba(255, 99, 132, 0.6)',
            borderColor: 'rgba(255, 99, 132, 1)',
            borderRadius: 6
        }]
    },
    options: {
        plugins: {
            legend: { display: true },
            title: { display: true, text: 'Previous Period Durations' }
        },
        scales: {
            y: { beginAtZero: true, title: { display: true, text: 'Days' } },
            x: { title: { display: true, text: 'Start Date' } }
        }
    }
});

// ====== 2️⃣ Symptoms Tracker ======
let selectedSymptoms = [];

function toggleSymptom(btn, symptom) {
    btn.classList.toggle('active');
    
    if (btn.classList.contains('active')) {
        if (!selectedSymptoms.includes(symptom)) selectedSymptoms.push(symptom);
    } else {
        selectedSymptoms = selectedSymptoms.filter(s => s !== symptom);
    }
    
    document.getElementById('symptomCount').textContent = selectedSymptoms.length + ' Selected';
}

function analyzeSymptoms() {
    if (selectedSymptoms.length === 0) {
        alert('Kripya pehle symptoms select karein!');
        return;
    }

    const tips = [];

    if (selectedSymptoms.includes('Cramps')) {
        tips.push({icon:'🌡️', text:'Hot water bag use karein pet par - heat therapy cramps ko reduce karti hai'});
        tips.push({icon:'🧘‍♀️', text:'Child pose aur butterfly yoga poses try karein'});
    }
    if (selectedSymptoms.includes('Headache')) {
        tips.push({icon:'💧', text:'Dehydration headache ka major cause hai - zyada paani piyein'});
        tips.push({icon:'🌿', text:'Peppermint tea ya chamomile tea headache relief deti hai'});
    }
    if (selectedSymptoms.includes('Mood Swings')) {
        tips.push({icon:'🎵', text:'Relaxing music sunein ya meditation karein'});
        tips.push({icon:'🏃‍♀️', text:'Light exercise endorphins release karta hai jo mood improve karta hai'});
    }
    if (selectedSymptoms.includes('Fatigue')) {
        tips.push({icon:'⚡', text:'Iron-rich foods: spinach, dates, pomegranate, beetroot khayein'});
        tips.push({icon:'🍵', text:'Green tea energy boost deti hai without caffeine overload'});
    }
    if (selectedSymptoms.includes('Bloating')) {
        tips.push({icon:'🥗', text:'Salty aur processed foods avoid karein'});
        tips.push({icon:'🚶‍♀️', text:'15-20 minute walk digestion improve karta hai'});
    }
    if (selectedSymptoms.includes('Nausea')) {
        tips.push({icon:'🍋', text:'Ginger tea ya lemon water nausea mein bahut effective hai'});
        tips.push({icon:'🍪', text:'Chhote chhote meals frequent intervals par khayein'});
    }
    if (selectedSymptoms.includes('Back Pain')) {
        tips.push({icon:'🛁', text:'Warm bath lein ya heating pad use karein'});
        tips.push({icon:'💆‍♀️', text:'Gentle back massage ya acupressure try karein'});
    }
    if (selectedSymptoms.includes('Acne')) {
        tips.push({icon:'🧼', text:'Face ko gentle cleanser se 2 times clean karein'});
        tips.push({icon:'💧', text:'Hydration aur proper sleep skin health ke liye zaroori hai'});
    }

    tips.push({icon:'💊', text:'Agar symptoms severe hain toh gynecologist se consult karein'});
    tips.push({icon:'📝', text:'Regular symptoms track karna patterns samajhne mein help karta hai'});

    const container = document.getElementById('tipsContainer');
    container.innerHTML = tips.map(tip => `
        <div class="tip-item">
            <div class="icon">${tip.icon}</div>
            <div class="text">${tip.text}</div>
        </div>
    `).join('');
}


// ====== Dummy Excel Export ======

// User data for Excel export
const userData = {
    name: "<?php echo $name; ?>",
    email: "<?php echo $user['email']; ?>",
    age: "<?php echo $age; ?>",
    height: "<?php echo $height; ?>",
    weight: "<?php echo $weight; ?>",
    bmi: "<?php echo $bmi; ?>",
    cycleLength: "<?php echo $cycleLength; ?>",
    periodDuration: "<?php echo $periodDuration; ?>",
    lastPeriodDate: "<?php echo $lastPeriodDate; ?>"
};

// Previous periods
const previousPeriods = <?php echo json_encode(array_map(function($d, $du){ return ['date'=>$d,'duration'=>$du]; }, $periodLabels, $periodDurations)); ?>;


// Excel export
function exportToExcel() {
    const wb = XLSX.utils.book_new();

    // Personal Info
    const personalData = [
        ['FemCare - Health Report'],
        ['Generated on: ' + new Date().toLocaleString()],
        [],
        ['Name', userData.name],
        ['Email', userData.email],
        ['Age', userData.age],
        ['Height', userData.height + ' cm'],
        ['Weight', userData.weight + ' kg'],
        ['BMI', userData.bmi],
        ['Cycle Length', userData.cycleLength + ' days'],
        ['Period Duration', userData.periodDuration + ' days'],
        ['Last Period', userData.lastPeriodDate],
    ];
    const ws1 = XLSX.utils.aoa_to_sheet(personalData);
    XLSX.utils.book_append_sheet(wb, ws1, 'Personal Info');

    // Previous Period History
    const prevPeriodData = [
        ['Previous Period History'],
        ['Start Date', 'Duration (days)']
    ];
    previousPeriods.forEach(p => prevPeriodData.push([p.date, p.duration]));
    const wsPrev = XLSX.utils.aoa_to_sheet(prevPeriodData);
    XLSX.utils.book_append_sheet(wb, wsPrev, 'Prev Periods');

    const fileName = `FemCare_Report_${userData.name}_${new Date().toISOString().split('T')[0]}.xlsx`;
    XLSX.writeFile(wb, fileName);

    alert('✅ Excel file successfully downloaded!');
}

// Map hobbies to YouTube video IDs
const hobbyVideos = {
    music: "I3OJUwILelU",
    gaming: "LlDa1EAemhg",
    fitness: "cbKkB3POqaY",
    cooking: "9Kf7wXcHJIs",
    coding: "GLFNYCgkx6g"
};

// Function to play video based on selected hobby
function setVideo() {
    const hobby = document.getElementById('hobbySelect').value;
    if (!hobby) return alert("Kripya hobby select karein!");
    
    const videoId = hobbyVideos[hobby] || "dQw4w9WgXcQ";
    document.getElementById('hobbyVideo').src = `https://www.youtube.com/embed/${videoId}?autoplay=1&mute=1`;
}



function generateMiniCalendar(lastPeriodDate, cycleLength, periodDuration) {
    const calendarEl = document.getElementById('miniCalendar');
    calendarEl.innerHTML = '';

    const today = new Date();
    const year = today.getFullYear();
    const month = today.getMonth();

    const firstDay = new Date(year, month, 1).getDay();
    const daysInMonth = new Date(year, month + 1, 0).getDate();

    // Calculate period days in current month
    let periodDays = [];
    const lastPeriod = new Date(lastPeriodDate);

    // Generate next few period days
    for (let i = 0; i < 3; i++) {
        const periodStart = new Date(lastPeriod);
        periodStart.setDate(lastPeriod.getDate() + i * cycleLength);

        for (let d = 0; d < periodDuration; d++) {
            const pd = new Date(periodStart);
            pd.setDate(periodStart.getDate() + d);
            if (pd.getMonth() === month) {
                periodDays.push(pd.getDate());
            }
        }
    }

    // Empty slots before first day
    for (let i = 0; i < firstDay; i++) {
        const empty = document.createElement('div');
        calendarEl.appendChild(empty);
    }

    // Add days
    for (let day = 1; day <= daysInMonth; day++) {
        const dayEl = document.createElement('div');
        dayEl.textContent = day;

        if (day === today.getDate()) {
            dayEl.classList.add('today');
        }

        if (periodDays.includes(day)) {
            dayEl.classList.add('period-day');
        }

        calendarEl.appendChild(dayEl);
    }
}

// Call the function with user's last period info
generateMiniCalendar('<?php echo $lastPeriodDate; ?>', <?php echo $cycleLength; ?>, <?php echo $periodDuration; ?>);




function showHobbyGif() {
    const hobby = document.getElementById('hobbySelect').value;
    const container = document.getElementById('hobbyGifContainer');

    const hobbyGifs = {
        music: 'img/music.gif',
        gaming: 'img/gaming.gif',
        fitness: 'img/fitness.gif',
        cooking: 'img/cooking.gif',
        coding: 'img/coding.gif'
    };

    if(hobby && hobbyGifs[hobby]) {
        container.innerHTML = `<img src="${hobbyGifs[hobby]}" alt="${hobby} GIF">`;
    } else {
        container.innerHTML = '';
    }
}

async function sendMessage() {
    const input = document.getElementById('chatInput');
    const message = input.value.trim();
    if (!message) return;

    const chatMessages = document.getElementById('chatMessages');

    // Show user message
    const userDiv = document.createElement('div');
    userDiv.className = 'message user';
    userDiv.textContent = message;
    chatMessages.appendChild(userDiv);
    input.value = '';
    chatMessages.scrollTop = chatMessages.scrollHeight;

    // Loading message
    const aiDiv = document.createElement('div');
    aiDiv.className = 'message ai';
    aiDiv.textContent = "💭 Thinking...";
    chatMessages.appendChild(aiDiv);
    chatMessages.scrollTop = chatMessages.scrollHeight;

    try {
        const response = await fetch('chat_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message })
        });

        const data = await response.json();
        aiDiv.textContent = data.reply || "Sorry, AI is not responding right now.";
    } catch (err) {
        aiDiv.textContent = "❌ Sorry, AI server is not responding 😔.";
    }

    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Water Reminder System
let waterInterval = 60 * 60 * 1000; // 1 hour in milliseconds (change as needed)
let waterTimer;

function showWaterReminder() {
    const reminder = document.getElementById('waterReminder');
    reminder.classList.remove('hidden');

    // Optional: Play alert sound
    const audio = new Audio('https://actions.google.com/sounds/v1/alarms/alarm_clock.ogg');
    audio.play();
}

function dismissWaterReminder() {
    const reminder = document.getElementById('waterReminder');
    reminder.classList.add('hidden');
    resetWaterTimer();
}

function resetWaterTimer() {
    clearTimeout(waterTimer);
    waterTimer = setTimeout(showWaterReminder, waterInterval);
}

// Start timer on page load
window.addEventListener('load', () => {
    resetWaterTimer();
});


let waterIntervalId;
let waterAudio;
let waterLevel = 0;
const totalGlasses = 8; // Target water intake

function startWaterReminder() {
    const intervalMinutes = parseInt(document.getElementById('waterInterval').value);
    if (!intervalMinutes || intervalMinutes <= 0) {
        alert("Please enter a valid number of minutes!");
        return;
    }

    if (waterIntervalId) clearInterval(waterIntervalId);
    if (waterAudio) waterAudio.pause();

    const remind = () => {
        waterAudio = new Audio('https://actions.google.com/sounds/v1/alarms/alarm_clock.ogg');
        waterAudio.loop = true;
        waterAudio.play();

        const userConfirmed = confirm("💧 Time to drink water! Click OK after drinking.");
        if (userConfirmed) {
            waterAudio.pause();
            waterAudio.currentTime = 0;
            addWater(); // Automatically add a glass
        }
    }

    remind(); // first reminder immediately
    waterIntervalId = setInterval(remind, intervalMinutes * 60 * 1000);
    alert(`✅ Water reminder set every ${intervalMinutes} minutes!`);
}

function stopWaterReminder() {
    if (waterIntervalId) clearInterval(waterIntervalId);
    if (waterAudio) {
        waterAudio.pause();
        waterAudio.currentTime = 0;
    }
    alert("🛑 Water reminder stopped.");
}

function addWater() {
    if (waterLevel < totalGlasses) {
        waterLevel++;
        updateWaterDisplay();
    } else {
        alert("🎉 You've reached your daily water target!");
    }
}

function updateWaterDisplay() {
    document.getElementById('waterLevel').textContent = waterLevel;
    const percentage = (waterLevel / totalGlasses) * 100;
    document.getElementById('waterFill').style.height = percentage + '%';
}

</script>


</body>
</html>
