<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$student_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get student details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

// Get student's roll number if exists in students table
$roll_number = "N/A";
$class_info = "Not Assigned";
try {
    $stmt2 = $pdo->prepare("SELECT roll_number, class, section FROM students WHERE user_id = ?");
    $stmt2->execute([$student_id]);
    $student_info = $stmt2->fetch();
    if ($student_info) {
        $roll_number = $student_info['roll_number'] ?? "N/A";
        $class_info = $student_info['class'] . " - " . $student_info['section'];
    }
} catch (Exception $e) {
    // If table doesn't exist, use defaults
}

// Include header
include 'header.php';
?>

<!-- Page Title -->
<div class="page-title">
    <div class="title-icon">
        <i class="fas fa-graduation-cap"></i>
    </div>
    <div>
        <h1>Student Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($username); ?>! Ready to learn today?</p>
        <div class="student-badges">
            <span class="badge"><i class="fas fa-id-card"></i> Roll No: <?php echo $roll_number; ?></span>
            <span class="badge"><i class="fas fa-school"></i> <?php echo $class_info; ?></span>
        </div>
    </div>
</div>

<!-- Main Dashboard Grid -->
<div class="dashboard-grid">
    <!-- Left Column -->
    <div class="dashboard-left">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <div class="welcome-content">
                <h2><i class="fas fa-user-graduate"></i> Welcome to Smart School</h2>
                <p>Your personalized learning dashboard. Track progress, access materials, and stay updated with your academic journey.</p>
                <div class="welcome-stats">
                    <div class="stat">
                        <span class="number">5</span>
                        <span class="label">Active Courses</span>
                    </div>
                    <div class="stat">
                        <span class="number">3</span>
                        <span class="label">Pending Assignments</span>
                    </div>
                    <div class="stat">
                        <span class="number">92%</span>
                        <span class="label">Attendance</span>
                    </div>
                </div>
            </div>
            <div class="welcome-image">
                <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Student">
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="quick-actions">
                    <a href="my_courses.php" class="quick-action">
                        <div class="action-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="action-text">
                            <h4>My Courses</h4>
                            <p>Access your enrolled courses</p>
                        </div>
                    </a>

                    <a href="download_materials.php" class="quick-action">
                        <div class="action-icon">
                            <i class="fas fa-download"></i>
                        </div>
                        <div class="action-text">
                            <h4>Study Materials</h4>
                            <p>Download notes & resources</p>
                        </div>
                    </a>

                    <a href="my_grades.php" class="quick-action">
                        <div class="action-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="action-text">
                            <h4>My Grades</h4>
                            <p>View academic performance</p>
                        </div>
                    </a>

                    <a href="ask_question.php" class="quick-action">
                        <div class="action-icon">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <div class="action-text">
                            <h4>Ask Teacher</h4>
                            <p>Get help from instructors</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Today's Schedule -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-calendar-day"></i> Today's Schedule</h3>
            </div>
            <div class="card-body">
                <div class="schedule-list">
                    <div class="schedule-item active">
                        <div class="schedule-time">
                            <span class="time">09:00 - 10:00</span>
                            <span class="status live">LIVE</span>
                        </div>
                        <div class="schedule-details">
                            <h4>Mathematics</h4>
                            <p>Algebra - Chapter 5</p>
                            <div class="schedule-meta">
                                <span><i class="fas fa-user"></i> Mr. Smith</span>
                                <span><i class="fas fa-video"></i> Online Class</span>
                            </div>
                        </div>
                        <button class="btn-join">Join Now</button>
                    </div>

                    <div class="schedule-item">
                        <div class="schedule-time">
                            <span class="time">11:00 - 12:00</span>
                            <span class="status upcoming">Upcoming</span>
                        </div>
                        <div class="schedule-details">
                            <h4>Physics</h4>
                            <p>Mechanics - Laws of Motion</p>
                            <div class="schedule-meta">
                                <span><i class="fas fa-user"></i> Ms. Johnson</span>
                                <span><i class="fas fa-chalkboard"></i> Room 204</span>
                            </div>
                        </div>
                        <button class="btn-remind">Set Reminder</button>
                    </div>

                    <div class="schedule-item">
                        <div class="schedule-time">
                            <span class="time">14:00 - 15:00</span>
                            <span class="status upcoming">Upcoming</span>
                        </div>
                        <div class="schedule-details">
                            <h4>Computer Science</h4>
                            <p>Programming Basics - Python</p>
                            <div class="schedule-meta">
                                <span><i class="fas fa-user"></i> Mr. Davis</span>
                                <span><i class="fas fa-laptop-code"></i> Lab 3</span>
                            </div>
                        </div>
                        <button class="btn-remind">Set Reminder</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="dashboard-right">
        <!-- Attendance Card -->
        <div class="card attendance-card">
            <div class="card-header">
                <h3><i class="fas fa-calendar-check"></i> Today's Attendance</h3>
                <span class="attendance-percentage">92%</span>
            </div>
            <div class="card-body">
                <div class="attendance-message">
                    <p><strong>Mark your attendance for today:</strong></p>
                    <p>Classes attended: <span class="text-success">23/25</span></p>
                </div>

                <div class="attendance-options">
                    <button class="attendance-btn present active" onclick="markAttendance('present')">
                        <i class="fas fa-check-circle"></i>
                        <span>Present</span>
                    </button>

                    <button class="attendance-btn absent" onclick="markAttendance('absent')">
                        <i class="fas fa-times-circle"></i>
                        <span>Absent</span>
                    </button>

                    <button class="attendance-btn leave" onclick="markAttendance('leave')">
                        <i class="fas fa-envelope"></i>
                        <span>On Leave</span>
                    </button>
                </div>

                <div class="attendance-calendar">
                    <div class="calendar-header">
                        <button class="btn-calendar"><i class="fas fa-chevron-left"></i></button>
                        <span class="month">February 2024</span>
                        <button class="btn-calendar"><i class="fas fa-chevron-right"></i></button>
                    </div>
                    <div class="calendar-grid">
                        <div class="day-header">Mon</div>
                        <div class="day-header">Tue</div>
                        <div class="day-header">Wed</div>
                        <div class="day-header">Thu</div>
                        <div class="day-header">Fri</div>
                        <div class="day-header">Sat</div>
                        <div class="day-header">Sun</div>

                        <!-- Sample calendar days with attendance marks -->
                        <div class="day present">1</div>
                        <div class="day present">2</div>
                        <div class="day absent">3</div>
                        <div class="day present">4</div>
                        <div class="day leave">5</div>
                        <div class="day">6</div>
                        <div class="day">7</div>
                        <div class="day present">8</div>
                        <div class="day present">9</div>
                        <div class="day present">10</div>
                        <div class="day present">11</div>
                        <div class="day present">12</div>
                        <div class="day">13</div>
                        <div class="day">14</div>
                        <!-- Current day highlighted -->
                        <div class="day today">15</div>
                        <!-- Rest of the calendar -->
                        <div class="day">16</div>
                        <div class="day">17</div>
                        <div class="day">18</div>
                        <div class="day">19</div>
                        <div class="day">20</div>
                        <div class="day">21</div>
                        <div class="day">22</div>
                        <div class="day">23</div>
                        <div class="day">24</div>
                        <div class="day">25</div>
                        <div class="day">26</div>
                        <div class="day">27</div>
                        <div class="day">28</div>
                        <div class="day">29</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Featured Videos -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-play-circle"></i> Featured Video Lectures</h3>
            </div>
            <div class="card-body">
                <div class="video-list">
                    <div class="video-item">
                        <div class="video-thumbnail">
                            <img src="https://img.youtube.com/vi/dQw4w9WgXcQ/mqdefault.jpg" alt="Math Lecture">
                            <div class="video-duration">15:30</div>
                            <div class="play-btn">
                                <i class="fas fa-play"></i>
                            </div>
                        </div>
                        <div class="video-info">
                            <h4>Algebra Basics</h4>
                            <p>Mathematics • Mr. Smith</p>
                            <div class="video-meta">
                                <span><i class="far fa-eye"></i> 1.2K views</span>
                                <span><i class="far fa-calendar"></i> 2 days ago</span>
                            </div>
                        </div>
                    </div>

                    <div class="video-item">
                        <div class="video-thumbnail">
                            <img src="https://img.youtube.com/vi/6g4bXr4X-cY/mqdefault.jpg" alt="Physics Lecture">
                            <div class="video-duration">22:15</div>
                            <div class="play-btn">
                                <i class="fas fa-play"></i>
                            </div>
                        </div>
                        <div class="video-info">
                            <h4>Newton's Laws</h4>
                            <p>Physics • Ms. Johnson</p>
                            <div class="video-meta">
                                <span><i class="far fa-eye"></i> 890 views</span>
                                <span><i class="far fa-calendar"></i> 1 week ago</span>
                            </div>
                        </div>
                    </div>

                    <div class="video-item">
                        <div class="video-thumbnail">
                            <img src="https://img.youtube.com/vi/rfscVS0vtbw/mqdefault.jpg" alt="Programming Lecture">
                            <div class="video-duration">18:45</div>
                            <div class="play-btn">
                                <i class="fas fa-play"></i>
                            </div>
                        </div>
                        <div class="video-info">
                            <h4>Python Introduction</h4>
                            <p>Computer Science • Mr. Davis</p>
                            <div class="video-meta">
                                <span><i class="far fa-eye"></i> 2.5K views</span>
                                <span><i class="far fa-calendar"></i> 3 weeks ago</span>
                            </div>
                        </div>
                    </div>
                </div>
                <a href="videos.php" class="view-all-link">
                    <i class="fas fa-video"></i> View All Video Lectures
                </a>
            </div>
        </div>

        <!-- Upcoming Deadlines -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clock"></i> Upcoming Deadlines</h3>
            </div>
            <div class="card-body">
                <div class="deadlines-list">
                    <div class="deadline-item urgent">
                        <div class="deadline-icon">
                            <i class="fas fa-exclamation-circle"></i>
                        </div>
                        <div class="deadline-content">
                            <h4>Math Assignment</h4>
                            <p>Due: Tomorrow, 11:59 PM</p>
                        </div>
                        <div class="deadline-action">
                            <a href="#" class="btn-sm">Submit</a>
                        </div>
                    </div>

                    <div class="deadline-item warning">
                        <div class="deadline-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="deadline-content">
                            <h4>Physics Project</h4>
                            <p>Due: 3 days left</p>
                        </div>
                        <div class="deadline-action">
                            <a href="#" class="btn-sm">Work on it</a>
                        </div>
                    </div>

                    <div class="deadline-item normal">
                        <div class="deadline-icon">
                            <i class="far fa-clock"></i>
                        </div>
                        <div class="deadline-content">
                            <h4>English Essay</h4>
                            <p>Due: Next week</p>
                        </div>
                        <div class="deadline-action">
                            <a href="#" class="btn-sm">Start</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Section -->
<div class="statistics-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-book"></i>
        </div>
        <div class="stat-content">
            <h3>Courses Completed</h3>
            <div class="stat-number">8</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: 80%"></div>
            </div>
            <p>80% of total curriculum</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-tasks"></i>
        </div>
        <div class="stat-content">
            <h3>Assignments Submitted</h3>
            <div class="stat-number">42</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: 95%"></div>
            </div>
            <p>95% completion rate</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-content">
            <h3>Average Score</h3>
            <div class="stat-number">85.5%</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: 85.5%"></div>
            </div>
            <p>Class rank: 12/150</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-award"></i>
        </div>
        <div class="stat-content">
            <h3>Achievements</h3>
            <div class="stat-number">7</div>
            <div class="achievement-icons">
                <i class="fas fa-medal"></i>
                <i class="fas fa-trophy"></i>
                <i class="fas fa-star"></i>
            </div>
            <p>Certificates earned</p>
        </div>
    </div>
</div>

<style>
    /* Student Dashboard Specific Styles */
    .student-badges {
        display: flex;
        gap: 10px;
        margin-top: 10px;
    }

    .badge {
        background: var(--primary);
        color: white;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    /* Dashboard Grid Layout */
    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 30px;
        margin-bottom: 30px;
    }

    @media (max-width: 1200px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Welcome Card */
    .welcome-card {
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        color: white;
        border-radius: var(--radius);
        padding: 30px;
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: var(--shadow);
    }

    .welcome-content h2 {
        color: white;
        margin-bottom: 15px;
        font-size: 1.8rem;
    }

    .welcome-content p {
        color: rgba(255, 255, 255, 0.9);
        margin-bottom: 25px;
        max-width: 600px;
        font-size: 1.05rem;
    }

    .welcome-stats {
        display: flex;
        gap: 30px;
    }

    .stat {
        text-align: center;
    }

    .stat .number {
        display: block;
        font-size: 2.2rem;
        font-weight: bold;
        margin-bottom: 5px;
    }

    .stat .label {
        font-size: 0.9rem;
        opacity: 0.9;
    }

    .welcome-image img {
        width: 150px;
        height: 150px;
        object-fit: contain;
        opacity: 0.9;
    }

    /* Quick Actions */
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    .quick-action {
        background: #f8fafc;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 20px;
        text-decoration: none;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 15px;
        transition: all 0.3s;
    }

    .quick-action:hover {
        border-color: var(--primary);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .action-icon {
        width: 50px;
        height: 50px;
        background: var(--primary);
        color: white;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
    }

    .action-text h4 {
        margin-bottom: 5px;
        font-size: 1.1rem;
    }

    .action-text p {
        color: var(--gray);
        font-size: 0.9rem;
        margin: 0;
    }

    /* Schedule */
    .schedule-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .schedule-item {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 20px;
        border-radius: 10px;
        border: 2px solid #e2e8f0;
        transition: all 0.3s;
    }

    .schedule-item.active {
        border-color: var(--primary);
        background: #f0f4ff;
    }

    .schedule-time {
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: 100px;
    }

    .schedule-time .time {
        font-weight: bold;
        color: var(--dark);
        font-size: 0.95rem;
    }

    .status {
        padding: 4px 10px;
        border-radius: 15px;
        font-size: 0.75rem;
        font-weight: bold;
        margin-top: 5px;
    }

    .status.live {
        background: #dc2626;
        color: white;
    }

    .status.upcoming {
        background: #f59e0b;
        color: white;
    }

    .schedule-details {
        flex: 1;
    }

    .schedule-details h4 {
        margin-bottom: 5px;
        color: var(--dark);
    }

    .schedule-details p {
        color: var(--gray);
        font-size: 0.9rem;
        margin-bottom: 8px;
    }

    .schedule-meta {
        display: flex;
        gap: 15px;
        font-size: 0.85rem;
        color: var(--gray);
    }

    .schedule-meta span {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .btn-join,
    .btn-remind {
        padding: 8px 20px;
        border-radius: 6px;
        border: none;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-join {
        background: var(--primary);
        color: white;
    }

    .btn-join:hover {
        background: var(--secondary);
    }

    .btn-remind {
        background: #f1f5f9;
        color: var(--dark);
        border: 1px solid #cbd5e1;
    }

    .btn-remind:hover {
        background: #e2e8f0;
    }

    /* Attendance Card */
    .attendance-card .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .attendance-percentage {
        background: #10b981;
        color: white;
        padding: 5px 15px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 1.1rem;
    }

    .attendance-message {
        background: #f8fafc;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }

    .text-success {
        color: #10b981;
        font-weight: bold;
    }

    .attendance-options {
        display: flex;
        gap: 10px;
        margin-bottom: 25px;
    }

    .attendance-btn {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        padding: 15px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        background: white;
        cursor: pointer;
        transition: all 0.3s;
    }

    .attendance-btn i {
        font-size: 1.8rem;
    }

    .attendance-btn.present i {
        color: #10b981;
    }

    .attendance-btn.absent i {
        color: #ef4444;
    }

    .attendance-btn.leave i {
        color: #f59e0b;
    }

    .attendance-btn.active {
        border-color: var(--primary);
        background: #f0f4ff;
    }

    .attendance-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .attendance-calendar {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 15px;
    }

    .calendar-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .btn-calendar {
        background: none;
        border: 1px solid #cbd5e1;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 5px;
    }

    .day-header {
        text-align: center;
        font-weight: bold;
        color: var(--gray);
        padding: 8px;
        font-size: 0.85rem;
    }

    .day {
        text-align: center;
        padding: 10px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .day:hover {
        background: #f1f5f9;
    }

    .day.present {
        background: #d1fae5;
        color: #065f46;
        font-weight: bold;
    }

    .day.absent {
        background: #fee2e2;
        color: #991b1b;
        font-weight: bold;
    }

    .day.leave {
        background: #fef3c7;
        color: #92400e;
        font-weight: bold;
    }

    .day.today {
        background: var(--primary);
        color: white;
        font-weight: bold;
        box-shadow: 0 2px 8px rgba(75, 108, 183, 0.3);
    }

    /* Video Lectures */
    .video-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-bottom: 15px;
    }

    .video-item {
        display: flex;
        gap: 15px;
        padding: 12px;
        border-radius: 8px;
        transition: background 0.3s;
    }

    .video-item:hover {
        background: #f8fafc;
    }

    .video-thumbnail {
        position: relative;
        width: 120px;
        height: 70px;
        border-radius: 6px;
        overflow: hidden;
        flex-shrink: 0;
    }

    .video-thumbnail img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .video-duration {
        position: absolute;
        bottom: 5px;
        right: 5px;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 2px 5px;
        border-radius: 3px;
        font-size: 0.7rem;
    }

    .play-btn {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: rgba(255, 255, 255, 0.9);
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 1.2rem;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .video-thumbnail:hover .play-btn {
        opacity: 1;
    }

    .video-info {
        flex: 1;
    }

    .video-info h4 {
        margin-bottom: 5px;
        font-size: 0.95rem;
    }

    .video-info p {
        color: var(--gray);
        font-size: 0.85rem;
        margin-bottom: 8px;
    }

    .video-meta {
        display: flex;
        gap: 15px;
        font-size: 0.8rem;
        color: #94a3b8;
    }

    .video-meta span {
        display: flex;
        align-items: center;
        gap: 3px;
    }

    .view-all-link {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--primary);
        text-decoration: none;
        font-weight: 500;
        padding: 10px;
        border-radius: 6px;
        transition: background 0.3s;
    }

    .view-all-link:hover {
        background: #f0f4ff;
    }

    /* Deadlines */
    .deadlines-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .deadline-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        border-radius: 8px;
    }

    .deadline-item.urgent {
        background: #fef2f2;
        border-left: 4px solid #ef4444;
    }

    .deadline-item.warning {
        background: #fffbeb;
        border-left: 4px solid #f59e0b;
    }

    .deadline-item.normal {
        background: #eff6ff;
        border-left: 4px solid #3b82f6;
    }

    .deadline-icon {
        font-size: 1.5rem;
    }

    .deadline-item.urgent .deadline-icon {
        color: #ef4444;
    }

    .deadline-item.warning .deadline-icon {
        color: #f59e0b;
    }

    .deadline-item.normal .deadline-icon {
        color: #3b82f6;
    }

    .deadline-content {
        flex: 1;
    }

    .deadline-content h4 {
        margin-bottom: 3px;
        font-size: 0.95rem;
    }

    .deadline-content p {
        color: var(--gray);
        font-size: 0.85rem;
        margin: 0;
    }

    .btn-sm {
        padding: 6px 15px;
        background: var(--primary);
        color: white;
        border: none;
        border-radius: 4px;
        font-size: 0.85rem;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.3s;
    }

    .btn-sm:hover {
        background: var(--secondary);
    }

    /* Statistics Grid */
    .statistics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 30px;
    }

    .stat-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .stat-card .stat-icon {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        color: white;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
    }

    .stat-content h3 {
        color: var(--gray);
        font-size: 0.9rem;
        margin-bottom: 5px;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: var(--dark);
        margin: 5px 0;
    }

    .progress-bar {
        height: 6px;
        background: #e2e8f0;
        border-radius: 3px;
        margin: 10px 0;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        border-radius: 3px;
    }

    .stat-content p {
        color: var(--gray);
        font-size: 0.85rem;
        margin: 0;
    }

    .achievement-icons {
        display: flex;
        gap: 10px;
        margin: 10px 0;
    }

    .achievement-icons i {
        color: #f59e0b;
        font-size: 1.5rem;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .welcome-card {
            flex-direction: column;
            text-align: center;
            gap: 30px;
        }

        .welcome-stats {
            flex-direction: column;
            gap: 20px;
        }

        .quick-actions {
            grid-template-columns: 1fr;
        }

        .schedule-item {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }

        .attendance-options {
            flex-direction: column;
        }

        .statistics-grid {
            grid-template-columns: 1fr;
        }

        .video-item {
            flex-direction: column;
            text-align: center;
        }

        .video-thumbnail {
            width: 100%;
            height: 150px;
        }
    }
</style>

<script>
    // Attendance Marking System
    function markAttendance(status) {
        // Remove active class from all buttons
        document.querySelectorAll('.attendance-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        // Add active class to clicked button
        event.target.closest('.attendance-btn').classList.add('active');

        // Show confirmation
        const statusText = status === 'present' ? 'Present' :
            status === 'absent' ? 'Absent' : 'On Leave';

        // In real app, send to server via AJAX
        // fetch('mark_attendance.php', {
        //     method: 'POST',
        //     body: JSON.stringify({status: status})
        // })

        // For demo, show message
        Swal.fire({
            icon: 'success',
            title: 'Attendance Marked!',
            text: `You marked yourself as ${statusText} for today.`,
            timer: 2000,
            showConfirmButton: false
        });

        // Update today's calendar
        const todayCell = document.querySelector('.day.today');
        todayCell.classList.remove('present', 'absent', 'leave');
        todayCell.classList.add(status);
    }

    // Join Class Button
    document.querySelectorAll('.btn-join').forEach(btn => {
        btn.addEventListener('click', function() {
            Swal.fire({
                title: 'Join Class',
                html: 'Connecting to virtual classroom...',
                timer: 2000,
                timerProgressBar: true,
                didOpen: () => {
                    Swal.showLoading();
                }
            }).then(() => {
                // Redirect to actual class
                window.open('https://meet.google.com', '_blank');
            });
        });
    });

    // Set Reminder
    document.querySelectorAll('.btn-remind').forEach(btn => {
        btn.addEventListener('click', function() {
            Swal.fire({
                icon: 'info',
                title: 'Reminder Set!',
                text: 'You will be notified 15 minutes before class.',
                timer: 1500,
                showConfirmButton: false
            });
        });
    });

    // Play Video
    document.querySelectorAll('.play-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            const videoTitle = this.closest('.video-item').querySelector('h4').textContent;
            Swal.fire({
                title: 'Playing Video',
                html: `<p>Loading: <strong>${videoTitle}</strong></p>`,
                timer: 1500,
                timerProgressBar: true,
                didOpen: () => {
                    Swal.showLoading();
                }
            }).then(() => {
                // Redirect to video page
                window.location.href = 'video_player.php';
            });
        });
    });

    // Initialize today's date
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date();
        const options = {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        };
        const dateString = today.toLocaleDateString('en-US', options);

        // You can display date somewhere if needed
        // document.getElementById('currentDate').textContent = dateString;

        // Auto-mark present for demo (in real app, check if already marked)
        setTimeout(() => {
            markAttendance('present');
        }, 1000);
    });
</script>

<!-- Add SweetAlert for beautiful alerts -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
// Include footer
include 'footer.php';
?>