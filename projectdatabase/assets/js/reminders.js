/**
 * Browser notification + in-app toast 5 minutes before the next room booking.
 * Uses a fingerprint of event id + date + start so we don't spam repeats.
 */

let lastAlertKey = "";

function toast(msg) {
    const el = document.getElementById("toast");
    if (!el) return;
    el.textContent = msg;
    el.classList.add("show");
    setTimeout(() => el.classList.remove("show"), 6500);
}

/**
 * @param {() => Promise<Array<Record<string, unknown>>>} loadItems — returns this user's upcoming rows from the API
 */
export function startReminderLoop(loadItems) {
    const tick = async () => {
        let permission = Notification.permission;
        if (permission === "default") {
            try {
                permission = await Notification.requestPermission();
            } catch {
                /* secure contexts only */
            }
        }

        const items = await loadItems();
        if (!items || !items.length) return;

        // Only active bookings should trigger alarms
        const active = items.filter((ev) => (ev.status || "Active") === "Active");
        if (!active.length) return;

        const now = new Date();
        let next = null;
        for (const ev of active) {
            const start = new Date(`${ev.date}T${ev.start_time}`);
            if (start > now && (!next || start < new Date(`${next.date}T${next.start_time}`))) {
                next = ev;
            }
        }
        if (!next) return;

        const start = new Date(`${next.date}T${next.start_time}`);
        const ms = start - now;
        const five = 5 * 60 * 1000;
        const key = `${next.id}-${next.date}-${next.start_time}`;

        if (ms > 0 && ms <= five && key !== lastAlertKey) {
            lastAlertKey = key;
            const subj = next.subject_name || "Booking";
            const rm = next.room || "?";
            const st = String(next.start_time).slice(0, 5);
            const line = `"${subj}" in room ${rm} starts soon (${st}).`;
            toast(`⏰ Soon: ${line}`);
            if (permission === "granted") {
                try {
                    new Notification("Room Scheduler", { body: line });
                } catch {
                    /* blocked */
                }
            }
        }
    };

    tick();
    setInterval(tick, 30 * 1000);
}
