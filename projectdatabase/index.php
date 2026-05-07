<?php
/**
 * Main Room Scheduling app (ITE 16) — requires login.
 */
require_once __DIR__ . "/includes/require_auth_page.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Scheduler</title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
    <header class="topnav">
        <div class="brand">
            <span class="brand-ico" aria-hidden="true">👨‍🏫</span>
            <span>SchedMaster</span>
        </div>
        <nav class="nav-links" aria-label="Main">
            <button type="button" class="nav-btn active" data-view="dashboard">Dashboard</button>
            <button type="button" class="nav-btn" data-view="myschedule">My Schedule</button>
            <button type="button" class="nav-btn" data-view="rooms">Room Schedules</button>
            <a class="nav-btn nav-logout" href="auth.php?page=logout">Logout</a>
        </nav>
    </header>

    <div class="wrap">
        <!-- Dashboard: welcome + today + upcoming cards -->
        <section id="view-dashboard" class="view active" aria-label="Dashboard">
            <div class="hero">
                <h2 id="dash-welcome">Welcome!</h2>
                <p>Here’s what’s on your plate today and what’s next.</p>
            </div>
            <h3 class="section-title">Today’s schedule</h3>
            <div id="dash-summary" class="schedule-list"></div>
            <h3 class="section-title" style="margin-top:1.5rem">Upcoming highlights</h3>
            <div id="dash-upcoming" class="grid-cards"></div>
            <div class="toolbar" style="margin-top:1.25rem">
                <button type="button" class="btn btn-main" data-open-modal>+ Add booking</button>
            </div>
        </section>

        <!-- My Schedule: list or mini calendar -->
        <section id="view-myschedule" class="view" aria-label="My schedule">
            <div class="toolbar">
                <button type="button" class="btn btn-main" data-open-modal>+ Add booking</button>
                <div class="toggle" role="group" aria-label="View mode">
                    <button type="button" id="btn-view-list" class="on">List</button>
                    <button type="button" id="btn-view-cal">Calendar</button>
                </div>
            </div>
            <div id="my-panel-cal" style="display:none">
                <div class="cal-wrap">
                    <div class="cal-head">
                        <button type="button" class="btn btn-sec" id="cal-prev" aria-label="Previous month">←</button>
                        <strong id="cal-label"></strong>
                        <button type="button" class="btn btn-sec" id="cal-next" aria-label="Next month">→</button>
                    </div>
                    <div class="cal-grid" id="cal-grid"></div>
                    <p class="card-meta" style="margin-top:0.75rem">Tip: tap a day to filter the list below.</p>
                </div>
            </div>
            <div id="my-list" class="schedule-list"></div>
        </section>

        <!-- All rooms: pick date + room, see timeline -->
        <section id="view-rooms" class="view" aria-label="Room schedules">
            <h3 class="section-title">Room availability</h3>
            <p class="card-meta">See who booked a room and spot free gaps. Double booking is blocked when you save.</p>
            <div class="toolbar">
                <label class="card-meta">Date
                    <input type="date" id="room-date" class="inp-line">
                </label>
                <label class="card-meta">Room
                    <select id="room-select" class="sel"></select>
                </label>
                <button type="button" class="btn btn-sec" id="room-refresh">Refresh</button>
            </div>
            <div id="room-timeline" class="timeline"></div>
        </section>
    </div>

    <!-- Modal: create / edit (posts to api/save.php) -->
    <div id="modal-back" class="modal-back" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="modal-box">
            <h3 id="modal-title">Booking</h3>
            <form id="schedule-form">
                <input type="hidden" name="id" value="">
                <div class="fld">
                    <label>Instructor / Organizer</label>
                    <input name="instructor" required placeholder="Your name or teacher">
                </div>
                <div class="fld">
                    <label>Room</label>
                    <input name="room" required placeholder="e.g. LAB-301">
                </div>
                <div class="fld">
                    <label>Subject / Activity</label>
                    <input name="subject_name" required placeholder="e.g. Database Systems">
                </div>
                <div class="fld">
                    <label>Section code</label>
                    <input name="section_code" placeholder="e.g. ITE 16">
                </div>
                <div class="fld">
                    <label>Day</label>
                    <select name="day" required>
                        <option value="">Select day</option>
                        <option>Monday</option>
                        <option>Tuesday</option>
                        <option>Wednesday</option>
                        <option>Thursday</option>
                        <option>Friday</option>
                        <option>Saturday</option>
                        <option>Sunday</option>
                    </select>
                </div>
                <div class="fld">
                    <label>Date</label>
                    <input type="date" name="date" required>
                </div>
                <div class="fld">
                    <label>Start</label>
                    <input type="time" name="start_time" required>
                </div>
                <div class="fld">
                    <label>End</label>
                    <input type="time" name="end_time" required>
                </div>
                <div class="fld">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="Active">Active</option>
                        <option>Completed</option>
                        <option>Cancelled</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-muted" id="modal-close">Cancel</button>
                    <button type="submit" class="btn btn-main">Save</button>
                </div>
            </form>
        </div>
    </div>

    <div id="toast" class="toast" role="status"></div>

    <script type="module" src="assets/js/app.js"></script>
</body>
</html>
