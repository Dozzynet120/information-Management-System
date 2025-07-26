<?php 
include 'db.php'; 
session_start(); 

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

$userId = $_SESSION['user']['id'];

// Handle Clock In / Clock Out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['photo'], $_POST['action'])) {
  $photo = $_POST['photo'];
  $action = $_POST['action'];

  if ($action === 'clock_in') {
    $stmt = $conn->prepare("INSERT INTO attendance_logs (user_id, photo) VALUES (?, ?)");
    if (!$stmt) {
      die("Database error: " . $conn->error);
    }
    $stmt->bind_param("is", $userId, $photo);
    if ($stmt->execute()) {
      echo "<script>alert('Clocked in successfully!');</script>";
    } else {
      echo "<script>alert('Failed to clock in');</script>";
    }

  } elseif ($action === 'clock_out') {
    $stmt = $conn->prepare("UPDATE attendance_logs SET clock_out = NOW() 
                            WHERE user_id = ? AND DATE(timestamp) = CURDATE() 
                            AND clock_out IS NULL ORDER BY timestamp DESC LIMIT 1");
    if (!$stmt) {
      die("Database error: " . $conn->error);
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
      echo "<script>alert('Clocked out successfully!');</script>";
    } else {
      echo "<script>alert('No clock-in found for today or already clocked out.');</script>";
    }
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Attendance</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: url('https://images.unsplash.com/photo-1557683304-673a23048d34?auto=format&fit=crop&w=1350&q=80') no-repeat center center fixed;
      background-size: cover;
      font-family: 'Segoe UI', sans-serif;
    }
    .card {
      backdrop-filter: blur(10px);
      background-color: rgba(255, 255, 255, 0.9);
      animation: fadeIn 1s ease-in-out;
      box-shadow: 0 0 20px rgba(0,0,0,0.2);
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .video-container {
      text-align: center;
    }
    .video-container video {
      border-radius: 10px;
      margin-bottom: 15px;
      width: 100%;
      max-width: 320px;
    }
  </style>
</head>
<body>
<div class="container d-flex justify-content-center align-items-center vh-100">
  <div class="card p-4 w-100" style="max-width: 400px;">
    <h4 class="text-center mb-3">Clock In / Out with Face</h4>
    
    <div class="video-container">
      <video autoplay muted></video>
    </div>
    
    <form method="POST" id="form">
      <input type="hidden" name="photo" id="photo">
      <input type="hidden" name="action" id="actionType">

      <button type="button" onclick="setAction('clock_in')" class="btn btn-success w-100 mb-2">Clock In</button>
      <button type="button" onclick="setAction('clock_out')" class="btn btn-danger w-100 mb-2">Clock Out</button>

      <a href="attendance_history.php" class="btn btn-outline-dark w-100">View Attendance History</a>
    </form>
  </div>
</div>

<script>
  function setAction(action) {
    document.getElementById('actionType').value = action;
    capture();
  }

  function capture() {
    const video = document.querySelector('video');
    const canvas = document.createElement('canvas');
    canvas.width = 320;
    canvas.height = 240;
    canvas.getContext('2d').drawImage(video, 0, 0);
    document.getElementById('photo').value = canvas.toDataURL();
    document.getElementById('form').submit();
  }

  navigator.mediaDevices.getUserMedia({ video: true }).then(stream => {
    document.querySelector('video').srcObject = stream;
  });
</script>

<!-- Optional: FaceAPI overlays (if using for detection) -->
<script defer src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
<script>
  Promise.all([
    faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
    faceapi.nets.faceLandmark68Net.loadFromUri('/models'),
    faceapi.nets.faceRecognitionNet.loadFromUri('/models'),
  ]).then(startVideo);

  function startVideo() {
    navigator.mediaDevices.getUserMedia({ video: {} })
      .then(stream => {
        document.querySelector('video').srcObject = stream;
      });
  }

  const video = document.querySelector("video");
  video.addEventListener("play", async () => {
    const canvas = faceapi.createCanvasFromMedia(video);
    document.body.append(canvas);
    const displaySize = { width: 320, height: 240 };
    faceapi.matchDimensions(canvas, displaySize);
    setInterval(async () => {
      const detections = await faceapi.detectAllFaces(video,
        new faceapi.TinyFaceDetectorOptions());
      canvas.getContext("2d").clearRect(0, 0, canvas.width, canvas.height);
      faceapi.draw.drawDetections(canvas, faceapi.resizeResults(detections, displaySize));
    }, 1000);
  });
</script>
</body>
</html>
