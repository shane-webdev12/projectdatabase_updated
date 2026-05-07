/**
 * Small fetch helpers — always send cookies so PHP sessions work.
 * Parses JSON safely so PHP/HTML error pages do not crash the app.
 */

async function parseJsonResponse(res) {
    const text = await res.text();
    if (!text) {
        return { success: false, message: "Empty response from server." };
    }
    try {
        return JSON.parse(text);
    } catch {
        console.error("Non-JSON response (first 200 chars):", text.slice(0, 200));
        return {
            success: false,
            message: "Server error or invalid response. Check PHP/MySQL setup.",
        };
    }
}

export async function getJSON(url) {
    const res = await fetch(url, { credentials: "same-origin" });
    if (res.status === 401) {
        window.location.href = "auth.php?page=login";
        return null;
    }
    const data = await parseJsonResponse(res);
    if (!res.ok && data && typeof data === "object" && !("success" in data)) {
        return { success: false, message: `HTTP ${res.status}` };
    }
    return data;
}

export async function postForm(url, formData) {
    const res = await fetch(url, {
        method: "POST",
        body: formData,
        credentials: "same-origin",
    });
    if (res.status === 401) {
        window.location.href = "auth.php?page=login";
        return null;
    }
    return parseJsonResponse(res);
}
