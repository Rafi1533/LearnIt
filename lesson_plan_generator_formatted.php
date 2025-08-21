<?php
// Start the session
session_start();

// Debug: Log session information
error_log("Session ID: " . session_id());
error_log("Session data: " . print_r($_SESSION, true));

// Check for common session variable names
$possibleSessionVars = ['username', 'user', 'admin_username', 'logged_in_user'];
$loggedInUser = null;

foreach ($possibleSessionVars as $var) {
  if (isset($_SESSION[$var])) {
    $loggedInUser = htmlspecialchars($_SESSION[$var]);
    error_log("Found session variable '$var' with value: " . $loggedInUser);
    break;
  }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lesson Plan Generator</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
  <script src="https://kit.fontawesome.com/a2d9d5a64b.js" crossorigin="anonymous"></script>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Inter', sans-serif;
    }
    body {
      background-color: #f7f7f8;
      display: flex;
      height: 100vh;
      color: #333;
      padding-top: 60px;
    }
    .navbar {
      width: 100%;
      height: auto;
      background-color: #0277bd;
      padding: 10px 20px;
      position: fixed;
      top: 0;
      left: 0;
      z-index: 1000;
      display: flex;
      align-items: center;
      justify-content: flex-start;
    }
    .navbar a {
      color: white;
      font-size: 16px;
      text-decoration: none;
      padding: 8px 14px;
      margin-right: 10px;
      border-radius: 4px;
      transition: background-color 0.3s;
    }
    .navbar a:hover {
      background-color: #01579b;
    }
    .sidebar {
      width: 280px;
      background-color: #f1f5f9;
      border-right: 1px solid #e5e7eb;
      display: flex;
      flex-direction: column;
      padding: 20px;
    }
    .sidebar h2 {
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: 20px;
    }
    .sidebar button,
    .sidebar .plan-item {
      background: #e2e8f0;
      border: none;
      padding: 12px 16px;
      border-radius: 10px;
      margin-bottom: 10px;
      text-align: left;
      display: flex;
      align-items: center;
      gap: 10px;
      transition: background 0.3s;
      cursor: pointer;
    }
    .sidebar button:hover,
    .sidebar .plan-item:hover {
      background: #cbd5e1;
    }
    .plan-history {
      flex-grow: 1;
      overflow-y: auto;
      margin-top: 10px;
    }
    .main-container {
      flex: 1;
      display: flex;
      flex-direction: column;
    }
    .header {
      padding: 20px;
      border-bottom: 1px solid #e5e7eb;
      font-weight: 600;
      font-size: 1.2rem;
    }
    .input-section {
      padding: 20px;
      display: flex;
      flex-direction: column;
      gap: 15px;
      background: #ffffff;
      border-bottom: 1px solid #e5e7eb;
    }
    .input-section select,
    .input-section input {
      padding: 12px 16px;
      border: 1px solid #cbd5e1;
      border-radius: 12px;
      outline: none;
      transition: border 0.3s;
    }
    .input-section select:focus,
    .input-section input:focus {
      border-color: #3b82f6;
    }
    .input-section button {
      background: #3b82f6;
      color: white;
      padding: 12px 16px;
      border: none;
      border-radius: 12px;
      cursor: pointer;
      transition: background 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 150px;
    }
    .input-section button:hover {
      background: #2563eb;
    }
    .output-section {
      flex: 1;
      padding: 20px;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 15px;
    }
    .output-section.hidden {
      display: none;
    }
    .preview-section {
      display: none;
      flex: 1;
      padding: 20px;
      overflow-y: auto;
      flex-direction: column;
      gap: 15px;
      background: #ffffff;
    }
    .preview-section.active {
      display: flex;
    }
    .preview-header {
      font-weight: 600;
      font-size: 1.2rem;
      margin-bottom: 15px;
    }
    .preview-actions {
      display: flex;
      gap: 10px;
      margin-bottom: 15px;
    }
    .preview-actions button {
      background: #3b82f6;
      color: white;
      padding: 10px 15px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: background 0.3s;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .preview-actions button:hover {
      background: #2563eb;
    }
    .preview-content {
      background-color: #e0e7ff;
      color: #1e3a8a;
      padding: 14px 18px;
      border-radius: 16px;
      font-size: 0.95rem;
      line-height: 1.4;
      white-space: pre-wrap;
    }
    .edit-section {
      display: none;
      flex: 1;
      padding: 20px;
      overflow-y: auto;
      flex-direction: column;
      gap: 15px;
      background: #ffffff;
    }
    .edit-section.active {
      display: flex;
    }
    .edit-section textarea {
      width: 100%;
      height: 400px;
      padding: 10px;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      resize: vertical;
      font-family: 'Inter', sans-serif;
      font-size: 0.95rem;
    }
    .edit-section .actions {
      display: flex;
      gap: 10px;
    }
    .edit-section button {
      background: #3b82f6;
      color: white;
      padding: 10px 15px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: background 0.3s;
    }
    .edit-section button:hover {
      background: #2563eb;
    }
    .edit-section button.cancel {
      background: #ef4444;
    }
    .edit-section button.cancel:hover {
      background: #dc2626;
    }
    .loading {
      font-style: italic;
      color: #64748b;
    }
    @media print {
      body {
        padding-top: 0;
      }
      .navbar, .sidebar, .input-section, .preview-actions, .edit-section {
        display: none;
      }
      .preview-section {
        display: block !important;
        padding: 0;
      }
      .preview-header {
        display: none;
      }
      .preview-content {
        background: none;
        color: #000;
        border: none;
        padding: 0;
        font-size: 12pt;
        line-height: 1.5;
        white-space: pre-wrap;
      }
    }
  </style>
</head>
<body>
  <div class="navbar">
    <a href="home.html">Home</a>
    <a href="stdlogout.php">Logout</a>
  </div>
  <div class="sidebar">
    <h2><i class="fas fa-book"></i> Lesson Plans</h2>
    <button onclick="startNewPlan()"><i class="fas fa-plus"></i> New Plan</button>
    <div class="plan-history" id="planHistory">
      <?php
        include 'db_connection.php';
        $query = "SELECT plan_id, subject, topic FROM lesson_plans WHERE username = ? ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $loggedInUser);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {
            $planId = $row['plan_id'];
            $subject = htmlspecialchars($row['subject']);
            $topic = htmlspecialchars($row['topic']);
            $title = "$subject - $topic";
            $formattedTitle = implode(' ', array_slice(explode(' ', $title), 0, 3)) . (str_word_count($title) > 3 ? '...' : '');
            $createdAt = date('H:i:s', $planId / 1000);
            echo "<div class='plan-item' onclick='loadPlan($planId)'>$formattedTitle - $createdAt</div>";
          }
        } else {
          error_log("No lesson plans found for user: " . $loggedInUser);
        }
        $stmt->close();
        $conn->close();
      ?>
    </div>
  </div>
  <div class="main-container">
    <div class="header">Lesson Plan Generator</div>
    <div class="input-section">
      <select id="gradeLevel">
        <option value="">Select Class</option>
        <option value="Class 1">Class 1</option>
        <option value="Class 2">Class 2</option>
        <option value="Class 3">Class 3</option>
        <option value="Class 4">Class 4</option>
        <option value="Class 5">Class 5</option>
        <option value="Class 6">Class 6</option>
        <option value="Class 7">Class 7</option>
        <option value="Class 8">Class 8</option>
        <option value="Class 9">Class 9</option>
        <option value="Class 10">Class 10</option>
      </select>
      <input type="text" id="school" placeholder="Enter School Name">
      <input type="text" id="subject" placeholder="Enter Subject (e.g., Mathematics, Bangla)">
      <input type="text" id="chapter" placeholder="Enter Chapter">
      <input type="text" id="topic" placeholder="Enter Topic (e.g., Fractions, Verb Tenses)">
      <input type="text" id="date" placeholder="Enter Date (e.g., 27/02/2023)">
      <input type="text" id="time" placeholder="Enter Start Time (e.g., 11:00 AM)">
      <input type="text" id="duration" placeholder="Enter Duration in minutes (e.g., 60)">
      <input type="text" id="day" placeholder="Enter Day (e.g., Monday)">
      <input type="text" id="numStudents" placeholder="Enter Number of Students (e.g., 33)">
      <button onclick="generateLessonPlan()"><i class="fas fa-cog"></i> Generate Plan</button>
    </div>
    <div class="output-section" id="outputBox"></div>
    <div class="preview-section" id="previewSection">
      <div class="preview-header">Lesson Plan Preview</div>
      <div class="preview-actions">
        <button onclick="editLessonPlan()"><i class="fas fa-edit"></i> Edit</button>
        <button onclick="downloadLessonPlan()"><i class="fas fa-download"></i> Download</button>
        <button onclick="printLessonPlan()"><i class="fas fa-print"></i> Print</button>
      </div>
      <div class="preview-content" id="previewContent"></div>
    </div>
    <div class="edit-section" id="editSection">
      <div class="preview-header">Edit Lesson Plan</div>
      <textarea id="editContent"></textarea>
      <div class="actions">
        <button onclick="saveEditedPlan()">Save</button>
        <button class="cancel" onclick="cancelEdit()">Cancel</button>
      </div>
    </div>
  </div>
  <script>
    const loggedInUser = <?php echo json_encode($loggedInUser); ?>;
    let currentPlanId = null;
    let currentPlanContent = '';

    function loadPlan(planId) {
      console.log('Loading plan with ID:', planId);
      fetch(`get_lesson_plan.php?plan_id=${planId}&username=${encodeURIComponent(loggedInUser)}`)
        .then(response => response.json())
        .then(data => {
          if (data.error) {
            console.error('Error loading plan:', data.error);
            alert('Failed to load lesson plan: ' + data.error);
            return;
          }
          currentPlanId = planId;
          currentPlanContent = data.content;
          showPreview();
        })
        .catch(error => {
          console.error('Error fetching plan:', error);
          alert('Failed to load lesson plan. Please try again.');
        });
    }

    function startNewPlan() {
      console.log('Starting new plan...');
      currentPlanId = Date.now();
      currentPlanContent = '';
      document.getElementById('outputBox').classList.remove('hidden');
      document.getElementById('outputBox').innerHTML = '';
      document.getElementById('previewSection').classList.remove('active');
      document.getElementById('editSection').classList.remove('active');
      document.getElementById('gradeLevel').value = '';
      document.getElementById('school').value = '';
      document.getElementById('subject').value = '';
      document.getElementById('chapter').value = '';
      document.getElementById('topic').value = '';
      document.getElementById('date').value = '';
      document.getElementById('time').value = '';
      document.getElementById('duration').value = '';
      document.getElementById('day').value = '';
      document.getElementById('numStudents').value = '';
    }

    function showPreview() {
      console.log('Showing preview...');
      document.getElementById('outputBox').classList.add('hidden');
      document.getElementById('previewSection').classList.add('active');
      document.getElementById('editSection').classList.remove('active');
      const previewContent = document.getElementById('previewContent');
      previewContent.textContent = currentPlanContent;
      console.log('Preview content set:', currentPlanContent);
    }

    function editLessonPlan() {
      console.log('Editing lesson plan...');
      document.getElementById('previewSection').classList.remove('active');
      document.getElementById('editSection').classList.add('active');
      document.getElementById('editContent').value = currentPlanContent;
    }

    function saveEditedPlan() {
      console.log('Saving edited plan...');
      currentPlanContent = document.getElementById('editContent').value;
      fetch('update_lesson_plan.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `plan_id=${currentPlanId}&username=${encodeURIComponent(loggedInUser)}&content=${encodeURIComponent(currentPlanContent)}`
      })
        .then(response => response.json())
        .then(data => {
          if (data.error) {
            console.error('Error saving plan:', data.error);
            alert('Failed to save lesson plan: ' + data.error);
            return;
          }
          console.log('Plan updated successfully');
          showPreview();
          location.reload();
        })
        .catch(error => {
          console.error('Error updating plan:', error);
          alert('Failed to save lesson plan. Please try again.');
        });
    }

    function cancelEdit() {
      console.log('Canceling edit...');
      showPreview();
    }

    function downloadLessonPlan() {
      console.log('Downloading lesson plan...');
      const blob = new Blob([currentPlanContent], { type: 'text/plain' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `Lesson_Plan_${currentPlanId}.txt`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    }

    function printLessonPlan() {
      console.log('Printing lesson plan...');
      window.print();
    }

    function calculateTimeSlots(startTime, duration) {
      console.log('Calculating time slots...');
      const timeRegex = /^(\d{1,2}):(\d{2})\s*(AM|PM)$/i;
      const match = startTime.match(timeRegex);
      if (!match) {
        console.error('Invalid time format:', startTime);
        return null;
      }

      let [_, hours, minutes, period] = match;
      hours = parseInt(hours);
      minutes = parseInt(minutes);

      if (period.toUpperCase() === 'PM' && hours !== 12) hours += 12;
      if (period.toUpperCase() === 'AM' && hours === 12) hours = 0;

      const startMinutes = hours * 60 + minutes;
      const totalDuration = parseInt(duration);

      const prepEnd = startMinutes + 5;
      const priorEnd = prepEnd + 5;
      const outcome1End = priorEnd + 10;
      const outcome2End = outcome1End + 19;
      const outcome3End = outcome2End + 15;
      const reviewEnd = outcome3End + 6;

      function formatTime(totalMins) {
        const hrs = Math.floor(totalMins / 60) % 24;
        const mins = totalMins % 60;
        const period = hrs >= 12 ? 'PM' : 'AM';
        const displayHours = hrs % 12 === 0 ? 12 : hrs % 12;
        return `${displayHours}:${mins.toString().padStart(2, '0')} ${period}`;
      }

      const slots = {
        prep: `${formatTime(startMinutes)} - ${formatTime(prepEnd)}`,
        prior: `${formatTime(prepEnd)} - ${formatTime(priorEnd)}`,
        outcome1: `${formatTime(priorEnd)} - ${formatTime(outcome1End)}`,
        outcome2: `${formatTime(outcome1End)} - ${formatTime(outcome2End)}`,
        outcome3: `${formatTime(outcome2End)} - ${formatTime(outcome3End)}`,
        review: `${formatTime(outcome3End)} - ${formatTime(reviewEnd)}`
      };
      console.log('Time slots calculated:', slots);
      return slots;
    }

    async function generateLessonPlan() {
      console.log('Generating lesson plan...');
      const grade = document.getElementById('gradeLevel').value;
      const school = document.getElementById('school').value.trim();
      const subject = document.getElementById('subject').value.trim();
      const chapter = document.getElementById('chapter').value.trim();
      const topic = document.getElementById('topic').value.trim();
      const date = document.getElementById('date').value.trim();
      const time = document.getElementById('time').value.trim();
      const duration = document.getElementById('duration').value.trim();
      const day = document.getElementById('day').value.trim();
      const numStudents = document.getElementById('numStudents').value.trim();

      if (!grade || !school || !subject || !chapter || !topic || !date || !time || !duration || !day || !numStudents) {
        alert('Please fill in all fields.');
        console.error('Input validation failed: Missing fields');
        return;
      }

      const dateRegex = /^\d{2}\/\d{2}\/\d{4}$/;
      if (!dateRegex.test(date)) {
        alert('Please enter the date in the format DD/MM/YYYY (e.g., 27/02/2023).');
        console.error('Input validation failed: Invalid date format:', date);
        return;
      }

      const timeRegex = /^\d{1,2}:\d{2}\s*(AM|PM)$/i;
      if (!timeRegex.test(time)) {
        alert('Please enter the time in the format HH:MM AM/PM (e.g., 11:00 AM).');
        console.error('Input validation failed: Invalid time format:', time);
        return;
      }

      const durationNum = parseInt(duration);
      if (isNaN(durationNum) || durationNum < 30 || durationNum > 120) {
        alert('Please enter a valid duration in minutes (between 30 and 120).');
        console.error('Input validation failed: Invalid duration:', duration);
        return;
      }

      const numStudentsNum = parseInt(numStudents);
      if (isNaN(numStudentsNum) || numStudentsNum < 1 || numStudentsNum > 100) {
        alert('Please enter a valid number of students (between 1 and 100).');
        console.error('Input validation failed: Invalid number of students:', numStudents);
        return;
      }

      const timeSlots = calculateTimeSlots(time, duration);
      if (!timeSlots) {
        alert('Invalid time format. Please use HH:MM AM/PM (e.g., 11:00 AM).');
        console.error('Time slot calculation failed');
        return;
      }

      const classNumber = parseInt(grade.replace('Class ', ''));
      const age = classNumber + 5;

      const outputBox = document.getElementById('outputBox');
      outputBox.classList.remove('hidden');
      const loadingMessage = document.createElement('div');
      loadingMessage.className = 'plan loading';
      loadingMessage.textContent = 'Generating lesson plan...';
      outputBox.innerHTML = '';
      outputBox.appendChild(loadingMessage);
      outputBox.scrollTop = outputBox.scrollHeight;

      const prompt = `
Generate a lesson plan for a ${grade} class in Bangladesh, following the National Curriculum, in the exact format provided below. Use the following details:
- Name of the School: ${school}
- Class: ${grade}
- Age: ${age} years
- No of Student: ${numStudents}
- Sub: ${subject}
- Chapter: ${chapter}
- Topic: ${topic}
- Date: ${date}
- Technology in daily life: ${duration}
- Time: ${time} - ${timeSlots.review.split(' - ')[1]}
- Day: ${day}

Format the lesson plan exactly like this, with the same sections, table structure, and headings:

Name of the School: [School Name]
Class: [Class]
Age: [Age]
No of Student: [No of Students]
LESSON PLAN
Sub: [Subject]
Chapter: [Chapter]
Topic: [Topic]
Date: [Date]
Technology in daily life: [Duration]
Time: [Time]
Day: [Day]

PREPARATION AND MOTIVATION:
  o [Brief description (1-2 sentences) of how the teacher will introduce the topic to engage students]
Time: ${timeSlots.prep}

EXPLORING PRIOR KNOWLEDGE: [Brief description (1-2 sentences) of how the teacher will assess prior knowledge]
Time: ${timeSlots.prior}

Learning Outcome | Ideas of Content | Time | Teaching Method | Activities | Assessment
--- | --- | --- | --- | --- | ---
1. [First learning outcome relevant to the topic] | [Relevant content for the topic] | ${timeSlots.outcome1} | [Method, e.g., Lecture Method] | Teacher: [Teacher's actions, 1-2 sentences] Students: [Students' actions, 1-2 sentences] | [Assessment method, 1 sentence]
2. [Second learning outcome relevant to the topic] | [Relevant content for the topic] | ${timeSlots.outcome2} | [Method, e.g., Question and Answer] | Teacher: [Teacher's actions, 1-2 sentences] Students: [Students' actions, 1-2 sentences] | [Assessment method, 1 sentence]
3. [Third learning outcome relevant to the topic] | [Relevant content for the topic] | ${timeSlots.outcome3} | [Method, e.g., Lecture and Question] | Teacher: [Teacher's actions, 1-2 sentences] Students: [Students' actions, 1-2 sentences] | [Assessment method, 1 sentence]

REVIEW AND HOMEWORK:
  [Description (1-2 sentences) of review activity and homework assignment]
Time: ${timeSlots.review}

SELF-REFLECTION:
  [Teacher's self-reflection on the lesson, 1-2 sentences]

Ensure the table has exactly 3 learning outcomes with corresponding activities and assessments. Use appropriate teaching methods and activities relevant to the topic and grade level. Keep descriptions concise (1-2 sentences per section).
`;

      try {
        console.log('Sending API request...');
        const response = await fetch("https://openrouter.ai/api/v1/chat/completions", {
          method: "POST",
          headers: {
            "Authorization": "Bearer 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",
            "Content-Type": "application/json"
          },
          body: JSON.stringify({
            model: "deepseek/deepseek-chat:free",
            messages: [{ role: "user", content: prompt }]
          })
        });

        if (!response.ok) {
          throw new Error(`API request failed with status ${response.status}: ${response.statusText}`);
        }

        const data = await response.json();
        if (!data.choices || !data.choices[0] || !data.choices[0].message || !data.choices[0].message.content) {
          throw new Error('Invalid API response: No content returned.');
        }

        currentPlanContent = data.choices[0].message.content;
        console.log('Lesson plan generated:', currentPlanContent);

        const formData = new FormData();
        formData.append('plan_id', currentPlanId);
        formData.append('username', loggedInUser);
        formData.append('school_name', school);
        formData.append('class', grade);
        formData.append('age', age);
        formData.append('num_students', numStudents);
        formData.append('subject', subject);
        formData.append('chapter', chapter);
        formData.append('topic', topic);
        formData.append('plan_date', date);
        formData.append('start_time', time);
        formData.append('duration', duration);
        formData.append('day', day);
        formData.append('content', currentPlanContent);

        const saveResponse = await fetch('save_lesson_plan.php', {
          method: 'POST',
          body: formData
        });

        const saveData = await saveResponse.json();
        if (saveData.error) {
          throw new Error('Failed to save lesson plan to database: ' + saveData.error);
        }

        console.log('Lesson plan saved to database');
        showPreview();
        location.reload();
      } catch (error) {
        console.error('Error generating lesson plan:', error);
        loadingMessage.classList.remove('loading');
        loadingMessage.textContent = `Failed to generate lesson plan: ${error.message}. Please check your inputs and try again, or contact support if the issue persists.`;
      }
    }
  </script>
</body>
</html>