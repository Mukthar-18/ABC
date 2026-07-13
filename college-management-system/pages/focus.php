<?php
define('PAGE_TITLE', 'Focus Mode');
require_once __DIR__ . '/../includes/header.php';
?>
<div class="focus-mode focus-mode-page" style="min-height:100vh;background:var(--gradient-dark);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:2rem;position:relative;">
    <div class="focus-header" style="position:absolute;top:2rem;left:2rem;right:2rem;display:flex;justify-content:space-between;align-items:center;">
        <h2 style="font-size:1.25rem;font-weight:700;color:rgba(255,255,255,0.8);">
            <i class="fas fa-brain me-2"></i>Focus Mode
        </h2>
        <div class="d-flex gap-2">
            <button class="timer-btn" id="fullscreen-toggle" data-tooltip="Fullscreen" style="width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12);color:rgba(255,255,255,0.6);">
                <i class="fas fa-expand"></i>
            </button>
        </div>
    </div>

    <div class="focus-tabs mb-4" style="display:flex;gap:0.5rem;background:rgba(255,255,255,0.06);padding:0.35rem;border-radius:9999px;">
        <button class="focus-tab pomodoro-tab active" data-mode="pomodoro" style="padding:0.5rem 1.25rem;border-radius:9999px;font-size:0.85rem;font-weight:600;color:rgba(255,255,255,0.5);transition:all 0.3s;background:rgba(255,255,255,0.12);color:#fff;">Pomodoro</button>
        <button class="focus-tab pomodoro-tab" data-mode="short-break" style="padding:0.5rem 1.25rem;border-radius:9999px;font-size:0.85rem;font-weight:600;color:rgba(255,255,255,0.5);transition:all 0.3s;">Study Timer</button>
        <button class="focus-tab pomodoro-tab" data-mode="custom" style="padding:0.5rem 1.25rem;border-radius:9999px;font-size:0.85rem;font-weight:600;color:rgba(255,255,255,0.5);transition:all 0.3s;">Break</button>
    </div>

    <div class="focus-timer" style="position:relative;width:320px;height:320px;display:flex;align-items:center;justify-content:center;">
        <svg width="320" height="320" viewBox="0 0 320 320" style="position:absolute;inset:0;transform:rotate(-90deg);">
            <defs>
                <linearGradient id="focusGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="#6366f1"/>
                    <stop offset="100%" stop-color="#06b6d4"/>
                </linearGradient>
            </defs>
            <circle cx="160" cy="160" r="140" fill="none" stroke="rgba(255,255,255,0.06)" stroke-width="6"/>
            <circle class="timer-circle" cx="160" cy="160" r="140" fill="none" stroke="url(#focusGradient)" stroke-width="6" stroke-linecap="round"
                    style="stroke-dasharray:880;stroke-dashoffset:0;transition:stroke-dashoffset 1s linear;"/>
        </svg>
        <div class="timer-display" id="timer-display" style="text-align:center;z-index:1;">
            <div class="timer-time" style="font-size:4rem;font-weight:700;color:#fff;letter-spacing:0.05em;font-variant-numeric:tabular-nums;">25:00</div>
            <div class="timer-label" style="font-size:0.85rem;color:rgba(255,255,255,0.5);margin-top:0.25rem;text-transform:uppercase;letter-spacing:0.1em;">Focus Time</div>
        </div>
    </div>

    <div class="timer-controls" style="display:flex;gap:1rem;margin-top:2rem;align-items:center;">
        <button class="timer-btn btn-reset-session" style="width:56px;height:56px;border-radius:50%;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12);color:#fff;font-size:1.25rem;display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-redo-alt"></i>
        </button>
        <button class="timer-btn primary-btn btn-start-session" style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#06b6d4);border:none;color:#fff;font-size:1.5rem;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 24px rgba(99,102,241,0.4);">
            <i class="fas fa-play"></i>
        </button>
        <button class="timer-btn btn-pause-session d-none" style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#f97316);border:none;color:#fff;font-size:1.5rem;display:none;align-items:center;justify-content:center;box-shadow:0 4px 24px rgba(245,158,11,0.4);">
            <i class="fas fa-pause"></i>
        </button>
        <button class="timer-btn btn-reset-session" style="width:56px;height:56px;border-radius:50%;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.12);color:#fff;font-size:1.25rem;display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-stop"></i>
        </button>
    </div>

    <div class="focus-tasks" style="margin-top:2.5rem;width:100%;max-width:420px;">
        <div class="d-flex gap-2 mb-3">
            <input type="text" id="task-input" class="form-input" placeholder="Add a task..." style="flex:1;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);color:rgba(255,255,255,0.8);padding:0.6rem 1rem;border-radius:8px;">
            <button id="add-task-btn" class="btn btn-primary btn-sm" style="padding:0.6rem 1rem;"><i class="fas fa-plus"></i></button>
        </div>
        <div id="task-checklist"></div>
    </div>

    <div class="focus-quote" style="margin-top:2rem;text-align:center;max-width:500px;padding:1.5rem;border-top:1px solid rgba(255,255,255,0.06);">
        <blockquote id="quote-display" style="font-size:1.05rem;color:rgba(255,255,255,0.6);font-style:italic;line-height:1.6;transition:opacity 0.5s;">The secret of getting ahead is getting started.</blockquote>
        <button id="next-quote-btn" class="btn btn-ghost btn-sm mt-2" style="color:rgba(255,255,255,0.4);font-size:0.8rem;"><i class="fas fa-sync me-1"></i>New Quote</button>
    </div>

    <div class="ambient-sounds" style="display:flex;gap:0.5rem;margin-top:1.5rem;flex-wrap:wrap;justify-content:center;">
        <button class="ambient-btn" data-sound="rain" onclick="toggleAmbient('rain')" style="padding:0.5rem 1rem;border-radius:9999px;font-size:0.8rem;color:rgba(255,255,255,0.5);background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);"><i class="fas fa-cloud-rain me-1"></i>Rain</button>
        <button class="ambient-btn" data-sound="ocean" onclick="toggleAmbient('ocean')" style="padding:0.5rem 1rem;border-radius:9999px;font-size:0.8rem;color:rgba(255,255,255,0.5);background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);"><i class="fas fa-water me-1"></i>Ocean</button>
        <button class="ambient-btn" data-sound="forest" onclick="toggleAmbient('forest')" style="padding:0.5rem 1rem;border-radius:9999px;font-size:0.8rem;color:rgba(255,255,255,0.5);background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);"><i class="fas fa-tree me-1"></i>Forest</button>
        <button class="ambient-btn" data-sound="cafe" onclick="toggleAmbient('cafe')" style="padding:0.5rem 1rem;border-radius:9999px;font-size:0.8rem;color:rgba(255,255,255,0.5);background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);"><i class="fas fa-mug-hot me-1"></i>Café</button>
        <button class="ambient-btn" data-sound="white" onclick="toggleAmbient('white')" style="padding:0.5rem 1rem;border-radius:9999px;font-size:0.8rem;color:rgba(255,255,255,0.5);background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);"><i class="fas fa-wave-square me-1"></i>White Noise</button>
    </div>

    <div class="focus-stats" style="position:absolute;bottom:2rem;display:flex;gap:2.5rem;">
        <div class="stat text-center">
            <div class="value" id="sessions-count" style="font-size:1.25rem;font-weight:700;color:rgba(255,255,255,0.8);">0</div>
            <div class="label" style="font-size:0.75rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:0.05em;">Sessions</div>
        </div>
        <div class="stat text-center">
            <div class="value" id="total-time" style="font-size:1.25rem;font-weight:700;color:rgba(255,255,255,0.8);">0h 0m</div>
            <div class="label" style="font-size:0.75rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:0.05em;">Total Focus</div>
        </div>
        <div class="stat text-center">
            <div class="value" id="tasks-count" style="font-size:1.25rem;font-weight:700;color:rgba(255,255,255,0.8);">0</div>
            <div class="label" style="font-size:0.75rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:0.05em;">Tasks Done</div>
        </div>
        <div class="stat text-center">
            <div style="width:60px;">
                <div style="height:4px;background:rgba(255,255,255,0.1);border-radius:2px;overflow:hidden;margin-top:0.5rem;">
                    <div id="daily-goal-progress" style="width:0%;height:100%;background:linear-gradient(135deg,#6366f1,#06b6d4);border-radius:2px;"></div>
                </div>
                <div class="label" style="font-size:0.65rem;color:rgba(255,255,255,0.3);text-transform:uppercase;letter-spacing:0.05em;margin-top:0.25rem;">Daily Goal</div>
            </div>
        </div>
    </div>
</div>

<script>
const focusState = {
    mode: 'pomodoro',
    pomodoro: { work: 25 * 60, break: 5 * 60 },
    custom: { time: 25 * 60 },
    currentTime: 25 * 60,
    isRunning: false,
    isBreak: false,
    interval: null,
    sessionsCompleted: 0,
    totalStudyTime: 0,
    dailyGoal: 4,
    tasksCompleted: 0,
    quoteIndex: 0,
    soundEnabled: false,
    soundVolume: 0.5,
    ambientAudio: null,
};

const focusQuotes = [
    'The secret of getting ahead is getting started. — Mark Twain',
    'Focus on being productive instead of busy. — Tim Ferriss',
    'The key is not to prioritize what\'s on your schedule, but to schedule your priorities. — Stephen Covey',
    'Do the hard jobs first. The easy jobs will take care of themselves. — Dale Carnegie',
    'Concentrate all your thoughts upon the work in hand. — Alexander Graham Bell',
    'It is not enough to be busy; so are the ants. The question is: what are we busy about? — Henry David Thoreau',
    'The only way to do great work is to love what you do. — Steve Jobs',
    'Don\'t watch the clock; do what it does. Keep going. — Sam Levenson',
    'Work hard in silence, let your success make the noise. — Frank Ocean',
    'The difference between ordinary and extraordinary is that little extra. — Jimmy Johnson',
    'Success is the sum of small efforts, repeated day in and day out. — Robert Collier',
    'You don\'t have to be extreme, just consistent. — Unknown',
];

function loadFocusStats() {
    const saved = localStorage.getItem('focusStats');
    if (saved) try {
        const stats = JSON.parse(saved);
        focusState.sessionsCompleted = stats.sessionsCompleted || 0;
        focusState.totalStudyTime = stats.totalStudyTime || 0;
        focusState.dailyGoal = stats.dailyGoal || 4;
        const today = new Date().toDateString();
        focusState.tasksCompleted = (stats.date === today) ? (stats.tasksCompleted || 0) : 0;
        if (stats.date !== today) {
            localStorage.setItem('focusStats', JSON.stringify({...stats, date: today, tasksCompleted: 0}));
        }
    } catch(e) {}
    updateFocusStatsUI();
}

function saveFocusStats() {
    const stats = {
        sessionsCompleted: focusState.sessionsCompleted,
        totalStudyTime: focusState.totalStudyTime,
        dailyGoal: focusState.dailyGoal,
        tasksCompleted: focusState.tasksCompleted,
        date: new Date().toDateString(),
    };
    localStorage.setItem('focusStats', JSON.stringify(stats));
}

function updateFocusStatsUI() {
    const se = document.getElementById('sessions-count');
    const te = document.getElementById('total-time');
    const tc = document.getElementById('tasks-count');
    const dg = document.getElementById('daily-goal-progress');
    if (se) se.textContent = focusState.sessionsCompleted;
    if (te) {
        const h = Math.floor(focusState.totalStudyTime / 3600);
        const m = Math.floor((focusState.totalStudyTime % 3600) / 60);
        te.textContent = h + 'h ' + m + 'm';
    }
    if (tc) tc.textContent = focusState.tasksCompleted;
    if (dg) {
        const p = focusState.dailyGoal > 0 ? Math.min((focusState.sessionsCompleted / focusState.dailyGoal) * 100, 100) : 0;
        dg.style.width = p + '%';
    }
}

function updateTimerDisplay() {
    const timeEl = document.querySelector('.timer-time');
    const labelEl = document.querySelector('.timer-label');
    const mins = Math.floor(focusState.currentTime / 60);
    const secs = focusState.currentTime % 60;
    if (timeEl) timeEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    if (labelEl) {
        labelEl.textContent = focusState.isBreak ? 'Break Time' : 'Focus Time';
        labelEl.style.color = focusState.isBreak ? 'rgba(52,211,153,0.7)' : 'rgba(255,255,255,0.5)';
    }
    const total = focusState.isBreak ? focusState.pomodoro.break : focusState.pomodoro.work;
    const circle = document.querySelector('.timer-circle');
    if (circle) {
        const circumference = 880;
        const offset = circumference * (1 - focusState.currentTime / total);
        circle.style.strokeDashoffset = offset;
    }
}

function startTimer() {
    if (focusState.isRunning) return;
    focusState.isRunning = true;
    focusState.interval = setInterval(() => {
        focusState.currentTime--;
        updateTimerDisplay();
        if (focusState.currentTime <= 0) {
            clearInterval(focusState.interval);
            focusState.isRunning = false;
            timerComplete();
        }
    }, 1000);
    document.querySelector('.btn-start-session').style.display = 'none';
    document.querySelector('.btn-pause-session').style.display = 'flex';
}

function pauseTimer() {
    if (!focusState.isRunning) return;
    clearInterval(focusState.interval);
    focusState.isRunning = false;
    document.querySelector('.btn-pause-session').style.display = 'none';
    document.querySelector('.btn-start-session').style.display = 'flex';
}

function resetTimer() {
    clearInterval(focusState.interval);
    focusState.isRunning = false;
    focusState.isBreak = false;
    focusState.currentTime = focusState.pomodoro.work;
    updateTimerDisplay();
    document.querySelector('.btn-pause-session').style.display = 'none';
    document.querySelector('.btn-start-session').style.display = 'flex';
}

function timerComplete() {
    if (focusState.isBreak) {
        focusState.isBreak = false;
        focusState.currentTime = focusState.pomodoro.work;
        showToast('Break over! Time to focus.', 'info');
    } else {
        focusState.isBreak = true;
        focusState.currentTime = focusState.pomodoro.break;
        focusState.sessionsCompleted++;
        focusState.totalStudyTime += focusState.pomodoro.work;
        saveFocusStats();
        updateFocusStatsUI();
        showToast('Great job! Take a break.', 'success');
    }
    updateTimerDisplay();
}

function addTask(text) {
    if (!text) return;
    const container = document.getElementById('task-checklist');
    const input = document.getElementById('task-input');
    if (!container) return;
    const item = document.createElement('div');
    item.className = 'task-item';
    item.style.cssText = 'display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;border-radius:8px;background:rgba(255,255,255,0.04);margin-bottom:0.5rem;cursor:pointer;';
    item.innerHTML = '<input type="checkbox" class="task-check" style="width:18px;height:18px;accent-color:#10b981;cursor:pointer;flex-shrink:0;"> <span class="task-text" style="flex:1;font-size:0.9rem;color:rgba(255,255,255,0.7);">' + text + '</span> <button class="task-delete" style="background:none;border:none;color:rgba(255,255,255,0.3);font-size:0.85rem;"><i class="fas fa-trash"></i></button>';
    container.appendChild(item);
    if (input) input.value = '';
    saveTasks();
}

function saveTasks() {
    const container = document.getElementById('task-checklist');
    if (!container) return;
    const tasks = [];
    container.querySelectorAll('.task-item').forEach(item => {
        tasks.push({
            text: item.querySelector('.task-text')?.textContent || '',
            completed: item.querySelector('.task-check')?.checked || false,
        });
    });
    localStorage.setItem('focusTasks', JSON.stringify(tasks));
}

function loadTasks() {
    const container = document.getElementById('task-checklist');
    if (!container) return;
    const saved = localStorage.getItem('focusTasks');
    if (!saved) return;
    try {
        JSON.parse(saved).forEach(task => {
            const item = document.createElement('div');
            item.className = 'task-item';
            item.style.cssText = 'display:flex;align-items:center;gap:0.75rem;padding:0.75rem 1rem;border-radius:8px;background:rgba(255,255,255,0.04);margin-bottom:0.5rem;cursor:pointer;';
            item.innerHTML = '<input type="checkbox" class="task-check" ' + (task.completed ? 'checked' : '') + ' style="width:18px;height:18px;accent-color:#10b981;cursor:pointer;flex-shrink:0;"> <span class="task-text" style="flex:1;font-size:0.9rem;color:rgba(255,255,255,0.7);' + (task.completed ? 'text-decoration:line-through;color:rgba(255,255,255,0.3);' : '') + '">' + task.text + '</span> <button class="task-delete" style="background:none;border:none;color:rgba(255,255,255,0.3);font-size:0.85rem;"><i class="fas fa-trash"></i></button>';
            container.appendChild(item);
        });
    } catch(e) {}
}

let ambientAudio = null;
let currentSound = '';

function toggleAmbient(sound) {
    const btns = document.querySelectorAll('.ambient-btn');
    if (ambientAudio && currentSound === sound) {
        ambientAudio.pause();
        ambientAudio = null;
        currentSound = '';
        btns.forEach(b => b.style.background = 'rgba(255,255,255,0.05)');
        return;
    }
    if (ambientAudio) { ambientAudio.pause(); ambientAudio = null; }
    ambientAudio = new Audio();
    ambientAudio.loop = true;
    ambientAudio.volume = 0.3;
    ambientAudio.src = 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-' + (['rain','ocean','forest','cafe','white'].indexOf(sound) + 1) + '.mp3';
    ambientAudio.play().catch(() => {});
    currentSound = sound;
    btns.forEach(b => {
        b.style.background = b.dataset.sound === sound ? 'rgba(255,255,255,0.15)' : 'rgba(255,255,255,0.05)';
        b.style.color = b.dataset.sound === sound ? '#fff' : 'rgba(255,255,255,0.5)';
    });
}

document.addEventListener('DOMContentLoaded', function() {
    loadFocusStats();
    loadTasks();

    const timerDisplay = document.getElementById('timer-display');
    if (timerDisplay) {
        focusState.currentTime = focusState.pomodoro.work;
        updateTimerDisplay();
    }

    document.querySelectorAll('.pomodoro-tab').forEach(tab => {
        tab.addEventListener('click', function() {
            if (focusState.isRunning) return;
            document.querySelectorAll('.pomodoro-tab').forEach(t => {
                t.style.background = 'transparent';
                t.style.color = 'rgba(255,255,255,0.5)';
            });
            this.style.background = 'rgba(255,255,255,0.12)';
            this.style.color = '#fff';
            const mode = this.dataset.mode;
            if (mode === 'pomodoro') { focusState.currentTime = focusState.pomodoro.work; focusState.isBreak = false; }
            else if (mode === 'short-break') { focusState.currentTime = focusState.pomodoro.break; focusState.isBreak = true; }
            else { focusState.currentTime = focusState.custom.time; focusState.isBreak = false; }
            updateTimerDisplay();
        });
    });

    document.querySelector('.btn-play-session')?.addEventListener('click', startTimer);
    document.querySelector('.btn-pause-session')?.addEventListener('click', pauseTimer);
    document.querySelectorAll('.btn-reset-session').forEach(b => b.addEventListener('click', resetTimer));
    document.querySelectorAll('.btn-start-session').forEach(b => b.addEventListener('click', startTimer));

    const taskInput = document.getElementById('task-input');
    const addBtn = document.getElementById('add-task-btn');
    if (addBtn && taskInput) {
        addBtn.addEventListener('click', () => addTask(taskInput.value.trim()));
        taskInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); addTask(taskInput.value.trim()); } });
    }

    const checklist = document.getElementById('task-checklist');
    if (checklist) {
        checklist.addEventListener('click', function(e) {
            const item = e.target.closest('.task-item');
            if (!item) return;
            if (e.target.closest('.task-check')) {
                const cb = item.querySelector('.task-check');
                const text = item.querySelector('.task-text');
                if (cb.checked) {
                    text.style.textDecoration = 'line-through';
                    text.style.color = 'rgba(255,255,255,0.3)';
                    focusState.tasksCompleted++;
                } else {
                    text.style.textDecoration = 'none';
                    text.style.color = 'rgba(255,255,255,0.7)';
                    focusState.tasksCompleted = Math.max(0, focusState.tasksCompleted - 1);
                }
                saveFocusStats();
                updateFocusStatsUI();
                saveTasks();
            } else if (e.target.closest('.task-delete')) {
                const cb = item.querySelector('.task-check');
                if (cb && cb.checked) {
                    focusState.tasksCompleted = Math.max(0, focusState.tasksCompleted - 1);
                    saveFocusStats();
                    updateFocusStatsUI();
                }
                item.remove();
                saveTasks();
            }
        });
    }

    const quoteEl = document.getElementById('quote-display');
    const nextQuoteBtn = document.getElementById('next-quote-btn');
    if (quoteEl) {
        focusState.quoteIndex = Math.floor(Math.random() * focusQuotes.length);
        quoteEl.textContent = focusQuotes[focusState.quoteIndex];
        if (nextQuoteBtn) {
            nextQuoteBtn.addEventListener('click', function() {
                focusState.quoteIndex = (focusState.quoteIndex + 1) % focusQuotes.length;
                quoteEl.textContent = focusQuotes[focusState.quoteIndex];
                quoteEl.style.opacity = '0';
                requestAnimationFrame(() => {
                    quoteEl.style.transition = 'opacity 0.5s';
                    quoteEl.style.opacity = '1';
                });
            });
        }
    }

    const fsBtn = document.getElementById('fullscreen-toggle');
    if (fsBtn) {
        fsBtn.addEventListener('click', function() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
                this.innerHTML = '<i class="fas fa-compress"></i>';
            } else {
                document.exitFullscreen().catch(() => {});
                this.innerHTML = '<i class="fas fa-expand"></i>';
            }
        });
        document.addEventListener('fullscreenchange', function() {
            fsBtn.innerHTML = document.fullscreenElement ? '<i class="fas fa-compress"></i>' : '<i class="fas fa-expand"></i>';
        });
    }

    if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
