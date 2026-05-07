/**
 * Main SPA controller: navigation, dashboard, my schedule, rooms, modal form.
 */
import { getJSON, postForm } from "./api.js";
import { startReminderLoop } from "./reminders.js";

/** DOM refs set in boot() after we confirm the page loaded */
let formEl = null;
let modalEl = null;

function todayStr() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, "0");
    const day = String(d.getDate()).padStart(2, "0");
    return `${y}-${m}-${day}`;
}

function addDaysStr(isoDate, n) {
    const [y, mo, da] = isoDate.split("-").map(Number);
    const d = new Date(y, mo - 1, da + n);
    const yy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, "0");
    const dd = String(d.getDate()).padStart(2, "0");
    return `${yy}-${mm}-${dd}`;
}

function showToast(msg) {
    const el = document.getElementById("toast");
    if (!el) return;
    el.textContent = msg;
    el.classList.add("show");
    setTimeout(() => el.classList.remove("show"), 4000);
}

function escapeHtml(s) {
    if (s == null) return "";
    const d = document.createElement("div");
    d.textContent = String(s);
    return d.innerHTML;
}

/** Safe for use inside double-quoted HTML attributes */
function escapeAttr(s) {
    return String(s ?? "")
        .replace(/&/g, "&amp;")
        .replace(/"/g, "&quot;")
        .replace(/</g, "&lt;");
}

function isCalendarMode() {
    const btn = document.getElementById("btn-view-cal");
    return btn ? btn.classList.contains("on") : false;
}

function showView(name) {
    document.querySelectorAll(".view").forEach((v) => v.classList.remove("active"));
    document.querySelectorAll(".nav-btn[data-view]").forEach((b) => b.classList.remove("active"));
    const view = document.getElementById(`view-${name}`);
    if (view) view.classList.add("active");
    const btn = document.querySelector(`.nav-btn[data-view="${name}"]`);
    if (btn) btn.classList.add("active");
    if (name === "dashboard") refreshDashboard();
    if (name === "myschedule") refreshMySchedule();
    if (name === "rooms") refreshRooms();
}

async function refreshDashboard() {
    const t = todayStr();
    const to = addDaysStr(t, 14);
    const mine = (await getJSON(`api/list.php?scope=my&from=${t}&to=${to}`)) || [];
    const meRes = await getJSON("api/me.php");
    const user = meRes?.user;

    const welcome = document.getElementById("dash-welcome");
    if (welcome) {
        welcome.textContent = user ? `Hey, ${user.username}! 👋` : "Welcome back!";
    }

    const todayItems = mine.filter((r) => r.date === t && r.status === "Active");
    const summary = document.getElementById("dash-summary");
    if (!summary) return;

    if (todayItems.length === 0) {
        summary.innerHTML =
            "<p class='card-meta'>No classes today — enjoy the break, or add something in <strong>My Schedule</strong>.</p>";
    } else {
        summary.innerHTML = todayItems
            .sort((a, b) => a.start_time.localeCompare(b.start_time))
            .map(
                (r) => `
            <div class="row-item" style="margin-bottom:0.5rem">
              <div>
                <strong>${escapeHtml(r.subject_name)}</strong>
               <div class="card-meta">
               ${String(r.start_time).slice(0, 5)}–${String(r.end_time).slice(0, 5)}
             · Room ${escapeHtml(r.room)}
 · 👨‍🏫 ${escapeHtml(r.instructor)}
 </div>
              <span class="pill pill-today">Today</span>
            </div>`
            )
            .join("");
    }

    const now = new Date();
    const upcoming = mine
        .filter((r) => {
            if (r.status !== "Active") return false;
            const end = new Date(`${r.date}T${r.end_time}`);
            return end > now;
        })
        .sort((a, b) => {
            const as = `${a.date}T${a.start_time}`;
            const bs = `${b.date}T${b.start_time}`;
            return as.localeCompare(bs);
        })
        .slice(0, 5);

    const upEl = document.getElementById("dash-upcoming");
    if (!upEl) return;

    if (upcoming.length === 0) {
        upEl.innerHTML = "<p class='empty-hint'>Nothing coming up — you're all clear.</p>";
    } else {
        upEl.innerHTML = upcoming
            .map(
                (r) => `
        <div class="card">
          <h3>📌 ${escapeHtml(r.subject_name)}</h3>
          <div class="card-meta">
            ${escapeHtml(r.day)} · ${escapeHtml(r.date)}<br>
            ${String(r.start_time).slice(0, 5)} – ${String(r.end_time).slice(0, 5)}<br>
            Room <strong>${escapeHtml(r.room)}</strong>
          </div>
        </div>`
            )
            .join("");
    }
}

let mySchedCache = [];
let calMonth = new Date().getMonth();
let calYear = new Date().getFullYear();
let selectedCalDate = todayStr();

function setToggle(mode) {
    const listBtn = document.getElementById("btn-view-list");
    const calBtn = document.getElementById("btn-view-cal");
    const panel = document.getElementById("my-panel-cal");
    if (listBtn) listBtn.classList.toggle("on", mode === "list");
    if (calBtn) calBtn.classList.toggle("on", mode === "cal");
    if (panel) panel.style.display = mode === "cal" ? "block" : "none";
}

async function refreshMySchedule() {
    const from = `${calYear}-${String(calMonth + 1).padStart(2, "0")}-01`;
    const to = addDaysStr(from, 40);
    mySchedCache = (await getJSON(`api/list.php?scope=my&from=${from}&to=${to}`)) || [];
    renderMyList();
    renderCalendarShell();
}

function renderMyList() {
    const box = document.getElementById("my-list");
    if (!box) return;

    let rows;
    if (isCalendarMode()) {
        rows = mySchedCache.filter((r) => r.date === selectedCalDate);
    } else {
        rows = mySchedCache.slice();
    }

    rows.sort((a, b) => {
        const da = `${a.date}T${a.start_time}`;
        const db = `${b.date}T${b.start_time}`;
        return da.localeCompare(db);
    });

    if (rows.length === 0) {
        const hint = isCalendarMode()
            ? `No bookings on ${selectedCalDate}. Pick another day or add one.`
            : "No items yet — tap “Add booking”.";
        box.innerHTML = `<p class="empty-hint">${hint}</p>`;
        return;
    }

    box.innerHTML = rows
        .map(
            (r) => `
    <div class="row-item" data-id="${r.id}">
      <div>
        <strong>${escapeHtml(r.subject_name)}</strong>
        <div class="card-meta">
    ${escapeHtml(r.instructor)} <br>
     ${escapeHtml(r.date)} · ${String(r.start_time).slice(0, 5)}–${String(r.end_time).slice(0, 5)} · Room ${escapeHtml(r.room)}
     ${r.section_code ? ` · ${escapeHtml(r.section_code)}` : ""}
      </div>
      </div>
      <div class="row-actions">
        <button type="button" class="btn-sm btn-edit" data-eid="${r.id}">Edit</button>
        <button type="button" class="btn-sm btn-del" data-del="${r.id}">Delete</button>
      </div>
    </div>`
        )
        .join("");

    box.querySelectorAll("[data-eid]").forEach((b) => {
        b.onclick = () => {
            const id = Number(b.getAttribute("data-eid"));
            const row = mySchedCache.find((x) => Number(x.id) === id);
            if (row) openModal(row);
        };
    });
    box.querySelectorAll("[data-del]").forEach((b) => {
        b.onclick = () => deleteRow(b.getAttribute("data-del"));
    });
}

function daysInMonth(y, m) {
    return new Date(y, m + 1, 0).getDate();
}

function renderCalendarShell() {
    const grid = document.getElementById("cal-grid");
    const labelEl = document.getElementById("cal-label");
    if (!grid || !labelEl) return;

    const firstDow = new Date(calYear, calMonth, 1).getDay();
    const dim = daysInMonth(calYear, calMonth);
    const label = new Date(calYear, calMonth, 1).toLocaleString(undefined, { month: "long", year: "numeric" });
    labelEl.textContent = label;

    const byDate = {};
    for (const r of mySchedCache) {
        byDate[r.date] = (byDate[r.date] || 0) + 1;
    }

    const dows = ["S", "M", "T", "W", "T", "F", "S"];
    let html = dows.map((d) => `<div class="cal-dow">${d}</div>`).join("");

    for (let i = 0; i < firstDow; i++) {
        html += `<div class="cal-day muted"></div>`;
    }
    const tStr = todayStr();
    for (let d = 1; d <= dim; d++) {
        const iso = `${calYear}-${String(calMonth + 1).padStart(2, "0")}-${String(d).padStart(2, "0")}`;
        const isToday = iso === tStr;
        const sel = iso === selectedCalDate;
        const has = byDate[iso] > 0;
        html += `<button type="button" class="cal-day ${isToday ? "today" : ""} ${sel ? "selected" : ""}" data-d="${iso}">
            ${d}${has ? '<span class="dot"></span>' : ""}
        </button>`;
    }
    grid.innerHTML = html;
    grid.querySelectorAll(".cal-day[data-d]").forEach((btn) => {
        btn.onclick = () => {
            selectedCalDate = btn.getAttribute("data-d");
            renderCalendarShell();
            renderMyList();
        };
    });
}

let roomList = [];

async function refreshRooms() {
    const dateInput = document.getElementById("room-date");
    const t = (dateInput && dateInput.value) || todayStr();
    const data = await getJSON(`api/list.php?scope=all&from=${t}&to=${t}`);
    const roomsJson = await getJSON("api/rooms.php");
    roomList = roomsJson?.rooms || [];

    const sel = document.getElementById("room-select");
    const tl = document.getElementById("room-timeline");
    if (!sel || !tl) return;

    if (roomList.length === 0) {
        sel.innerHTML = '<option value="">— no rooms yet —</option>';
        tl.innerHTML =
            "<p class='empty-hint'>No room data yet. Add a booking (any room name) and it will show up here.</p>";
        return;
    }

    const cur = sel.value;
    sel.innerHTML = roomList.map((r) => `<option value="${escapeAttr(r)}">${escapeHtml(r)}</option>`).join("");
    if (cur && roomList.includes(cur)) sel.value = cur;
    else sel.value = roomList[0];

    const room = sel.value;
    const booked = (data || [])
        .filter((r) => r.room === room && r.status === "Active")
        .sort((a, b) => a.start_time.localeCompare(b.start_time));

    if (booked.length === 0) {
        tl.innerHTML = `<div class="tl-slot tl-free">Room <strong>${escapeHtml(room)}</strong> looks free all day on ${escapeHtml(t)} (no bookings in the system).</div>`;
        return;
    }

    let html = "";
    const blocks = booked.map((r) => ({
        start: String(r.start_time).slice(0, 5),
        end: String(r.end_time).slice(0, 5),
        label: `${escapeHtml(r.subject_name)} — ${escapeHtml(r.owner_username)}`,
    }));

    for (let i = 0; i < blocks.length; i++) {
        if (i === 0 && blocks[i].start > "07:00") {
            html += `<div class="tl-slot tl-free">Free before ${blocks[i].start}</div>`;
        }
        html += `<div class="tl-slot"><strong>${blocks[i].start} – ${blocks[i].end}</strong><br>${blocks[i].label}</div>`;
        if (i < blocks.length - 1 && blocks[i].end < blocks[i + 1].start) {
            html += `<div class="tl-slot tl-free">Free ${blocks[i].end} – ${blocks[i + 1].start}</div>`;
        }
    }
    html += `<div class="tl-slot tl-free">After last booking — open until you add more.</div>`;
    tl.innerHTML = html;
}

function openModal(prefill) {
    if (!formEl) return;
    formEl.reset();
    const byName = (n) => formEl.querySelector(`[name="${n}"]`);
    const set = (n, v) => {
        const el = byName(n);
        if (el) el.value = v;
    };
    set("id", prefill?.id != null ? String(prefill.id) : "");
    set("instructor", prefill?.instructor || "");
    set("room", prefill?.room || "");
    set("subject_name", prefill?.subject_name || "");
    set("section_code", prefill?.section_code || "");
    set("day", prefill?.day || weekdayFromDate(prefill?.date || todayStr()));
    set("date", prefill?.date || todayStr());
    set("start_time", (prefill?.start_time || "09:00").toString().slice(0, 5));
    set("end_time", (prefill?.end_time || "10:00").toString().slice(0, 5));
    set("status", prefill?.status || "Active");
    if (modalEl) modalEl.classList.add("open");
}

function weekdayFromDate(iso) {
    const d = new Date(iso + "T12:00:00");
    return ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"][d.getDay()];
}

function closeModal() {
    if (modalEl) modalEl.classList.remove("open");
}

async function deleteRow(id) {
    if (!confirm("Delete this booking?")) return;
    const res = await getJSON(`api/delete.php?id=${encodeURIComponent(id)}`);
    if (res?.success) {
        showToast("Removed.");
        refreshDashboard();
        refreshMySchedule();
        refreshRooms();
    } else {
        showToast(res?.message || "Could not delete.");
    }
}

async function boot() {
    formEl = document.getElementById("schedule-form");
    modalEl = document.getElementById("modal-back");

    const me = await getJSON("api/me.php");
    if (!me) return;
    if (me.success === false) {
        showToast(me.message || "Could not load account.");
        return;
    }

    if (!formEl || !modalEl) {
        console.error("Room Scheduler: missing #schedule-form or #modal-back");
        return;
    }

    const calPrev = document.getElementById("cal-prev");
    const calNext = document.getElementById("cal-next");
    if (calPrev) {
        calPrev.onclick = () => {
            calMonth--;
            if (calMonth < 0) {
                calMonth = 11;
                calYear--;
            }
            refreshMySchedule();
        };
    }
    if (calNext) {
        calNext.onclick = () => {
            calMonth++;
            if (calMonth > 11) {
                calMonth = 0;
                calYear++;
            }
            refreshMySchedule();
        };
    }

    const modalClose = document.getElementById("modal-close");
    if (modalClose) modalClose.onclick = closeModal;
    modalEl.addEventListener("click", (e) => {
        if (e.target === modalEl) closeModal();
    });

    document.querySelectorAll("[data-open-modal]").forEach((b) => {
        b.onclick = () => openModal(null);
    });

    const dateField = formEl.querySelector('[name="date"]');
    if (dateField) {
        dateField.addEventListener("change", (e) => {
            const dayField = formEl.querySelector('[name="day"]');
            if (dayField) dayField.value = weekdayFromDate(e.target.value);
        });
    }

    formEl.addEventListener("submit", async (e) => {
        e.preventDefault();
        const fd = new FormData(formEl);
        const res = await postForm("api/save.php", fd);
        if (res?.success) {
            showToast(res.message);
            closeModal();
            refreshDashboard();
            refreshMySchedule();
            refreshRooms();
        } else {
            showToast(res?.message || "Something went wrong.");
        }
    });

    document.querySelectorAll(".nav-btn[data-view]").forEach((btn) => {
        btn.addEventListener("click", () => showView(btn.getAttribute("data-view")));
    });

    const btnList = document.getElementById("btn-view-list");
    const btnCal = document.getElementById("btn-view-cal");
    if (btnList) {
        btnList.onclick = () => {
            setToggle("list");
            renderMyList();
        };
    }
    if (btnCal) {
        btnCal.onclick = () => {
            setToggle("cal");
            renderCalendarShell();
            renderMyList();
        };
    }

    const roomDate = document.getElementById("room-date");
    const roomSelect = document.getElementById("room-select");
    const roomRefresh = document.getElementById("room-refresh");
    if (roomDate) {
        roomDate.value = todayStr();
        roomDate.onchange = refreshRooms;
    }
    if (roomSelect) roomSelect.onchange = refreshRooms;
    if (roomRefresh) roomRefresh.onclick = refreshRooms;

    showView("dashboard");

    startReminderLoop(async () => {
        const t = todayStr();
        const to = addDaysStr(t, 2);
        return (await getJSON(`api/list.php?scope=my&from=${t}&to=${to}`)) || [];
    });
}

boot();
