document.addEventListener("DOMContentLoaded", () => {
    if (!window.smartFanConfig) return;

    const config = window.smartFanConfig;
    const presenceStatus = document.getElementById("presenceStatus");
    const fanStatus = document.getElementById("fanStatus");
    const fanVisualStatus = document.getElementById("fanVisualStatus");
    const fanVisual = document.getElementById("fanVisual");
    const countdown = document.getElementById("countdown");
    const delaySelect = document.getElementById("delaySelect");
    const delayValue = document.getElementById("delayValue");
    const message = document.getElementById("message");
    const detectedButton = document.getElementById("detectedButton");
    const emptyButton = document.getElementById("emptyButton");

    let timerInterval = null;
    let remaining = 0;
    let delay = Number(config.delay);
    let presence = config.presence;
    let fan = config.status;

    function render() {
        presenceStatus.textContent = presence === "DETECTED" ? "Detected" : "Room empty";
        fanStatus.textContent = fan;
        fanVisualStatus.textContent = fan;
        fanStatus.classList.toggle("green-text", fan === "ON");
        fanVisual.classList.toggle("running", fan === "ON");
        delayValue.textContent = delay;
    }

    async function saveAction(action, extra = {}) {
        const response = await fetch(config.controlUrl, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ action, ...extra })
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || "Could not save the change.");
        }

        fan = result.fan;
        presence = result.presence;
        delay = Number(result.delay);
        render();
    }

    function stopTimer() {
        if (timerInterval) clearInterval(timerInterval);
        timerInterval = null;
        remaining = 0;
    }

    function startTimer() {
        stopTimer();
        remaining = delay;
        countdown.textContent = remaining + " seconds";

        timerInterval = setInterval(async () => {
            remaining -= 1;
            countdown.textContent = remaining + " seconds";

            if (remaining <= 0) {
                stopTimer();
                try {
                    await saveAction("timer_off");
                    countdown.textContent = "Finished";
                    message.textContent = "Timer completed. Fan is OFF.";
                } catch (error) {
                    message.textContent = error.message;
                }
            }
        }, 1000);
    }

    detectedButton.addEventListener("click", async () => {
        stopTimer();
        try {
            await saveAction("detected");
            countdown.textContent = "Not started";
            message.textContent = "Person detected. Fan is ON.";
        } catch (error) {
            message.textContent = error.message;
        }
    });

    emptyButton.addEventListener("click", async () => {
        try {
            await saveAction("empty");
            message.textContent = "Room is empty. OFF timer started.";
            startTimer();
        } catch (error) {
            message.textContent = error.message;
        }
    });

    delaySelect.addEventListener("change", async () => {
        const newDelay = Number(delaySelect.value);
        try {
            const response = await fetch(config.controlUrl, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action: "set_delay", delay: newDelay })
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || "Could not update timer.");
            }

            delay = Number(result.delay);
            render();

            if (timerInterval) {
                startTimer();
            }

            message.textContent = "OFF delay updated.";
        } catch (error) {
            message.textContent = error.message;
        }
    });

    render();
});
