const API_BASE = 'api/';

const state = {
    departments: [],
    specialties: [],
    doctors: [],
    selectedDepartment: null,
    selectedSpecialty: null,
    selectedDoctor: null,
    currentUser: null
};

/* инициализация */
document.addEventListener('DOMContentLoaded', () => {
    loadDepartments();
    checkAuth();
    setupEventListeners();
});

/* загрузка подразделений */
async function loadDepartments() {
    try {
        const response = await fetch(`${API_BASE}doctors.php`);
        const data = await response.json();
        state.departments = data.departments;
        populateDepartmentSelect();
    } catch (error) {
        console.error('Ошибка загрузки подразделений:', error);
    }
}

function populateDepartmentSelect() {
    const select = document.getElementById('departmentSelect');
    state.departments.forEach(dept => {
        const option = document.createElement('option');
        option.value = dept;
        option.textContent = dept;
        select.appendChild(option);
    });
}

/* загрузка специальностей */
async function loadSpecialties(department) {
    try {
        const response = await fetch(`${API_BASE}doctors.php?department=${encodeURIComponent(department)}`);
        const data = await response.json();
        state.specialties = data.specialties;
        populateSpecialtySelect();
        document.getElementById('specialtySelector').style.display = 'block';
    } catch (error) {
        console.error('Ошибка загрузки специальностей:', error);
    }
}

function populateSpecialtySelect() {
    const select = document.getElementById('specialtySelect');
    select.innerHTML = '<option value="">-- Выберите --</option>';
    state.specialties.forEach(spec => {
        const option = document.createElement('option');
        option.value = spec;
        option.textContent = spec;
        select.appendChild(option);
    });
}

/* загрузка врачей */
async function loadDoctors(department, specialty) {
    try {
        const response = await fetch(
            `${API_BASE}doctors.php?department=${encodeURIComponent(department)}&specialty=${encodeURIComponent(specialty)}`
        );
        const data = await response.json();
        state.doctors = data.doctors;
        renderSchedule();
        document.getElementById('scheduleSection').style.display = 'block';
    } catch (error) {
        console.error('Ошибка загрузки врачей:', error);
    }
}

/* рендер расписания */
async function renderSchedule() {
    const grid = document.getElementById('scheduleGrid');
    grid.innerHTML = '';

    for (const doctor of state.doctors) {
        const card = createDoctorCard(doctor);
        grid.appendChild(card);
        const slots = await loadDoctorSchedule(doctor.id);
        renderWeekSchedule(card, slots);
    }
}

function createDoctorCard(doctor) {
    const card = document.createElement('div');
    card.className = 'doctor-card';
    card.dataset.doctorId = doctor.id;

    const stars = '★'.repeat(doctor.rating) + '☆'.repeat(3 - doctor.rating);

    card.innerHTML = `
        <div class="doctor-card__header">
            <div>
                <div class="doctor-card__name">${doctor.full_name_short}</div>
                <div class="doctor-card__category">${doctor.category}</div>
                ${doctor.office ? `<div class="doctor-card__office">${doctor.office}</div>` : ''}
            </div>
            <div class="doctor-card__stars">${stars}</div>
        </div>
        <div class="schedule-week"></div>
    `;

    return card;
}

async function loadDoctorSchedule(doctorId) {
    try {
        const response = await fetch(`${API_BASE}schedule.php?doctor_id=${doctorId}`);
        const data = await response.json();
        return data.slots;
    } catch (error) {
        console.error('Ошибка загрузки расписания:', error);
        return [];
    }
}

function renderWeekSchedule(card, slots) {
    const weekGrid = card.querySelector('.schedule-week');
    const days = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];

    const slotsByDate = {};
    slots.forEach(slot => { slotsByDate[slot.slot_date] = slot; });

    const today = new Date();
    const monday = new Date(today);
    const dayOfWeek = today.getDay();
    const diff = dayOfWeek === 0 ? -6 : 1 - dayOfWeek;
    monday.setDate(today.getDate() + diff);

    for (let i = 0; i < 14; i++) {
        const date = new Date(monday);
        date.setDate(monday.getDate() + i);
        const dateStr = date.toISOString().split('T')[0];
        const dayName = days[date.getDay() === 0 ? 6 : date.getDay() - 1];

        const dayEl = document.createElement('div');
        dayEl.className = 'schedule-day';

        const slot = slotsByDate[dateStr];

        if (slot) {
            if (slot.available_places > 0) {
                dayEl.classList.add('schedule-day--available');
                dayEl.innerHTML = `
                    <div class="schedule-day__date">${date.getDate()}.${String(date.getMonth() + 1).padStart(2, '0')}</div>
                    <div class="schedule-day__time">${dayName}</div>
                    <div class="schedule-day__places">${slot.available_places} мест</div>
                `;
                dayEl.addEventListener('click', () => openCalendar(slot.doctor_id, dateStr));
            } else {
                dayEl.classList.add('schedule-day--full');
                dayEl.innerHTML = `
                    <div class="schedule-day__date">${date.getDate()}.${String(date.getMonth() + 1).padStart(2, '0')}</div>
                    <div class="schedule-day__time">${dayName}</div>
                    <div class="schedule-day__places">мест нет</div>
                `;
            }
        } else {
            dayEl.classList.add('schedule-day--empty');
            dayEl.innerHTML = `
                <div class="schedule-day__date">${date.getDate()}.${String(date.getMonth() + 1).padStart(2, '0')}</div>
                <div class="schedule-day__time">${dayName}</div>
            `;
        }

        weekGrid.appendChild(dayEl);
    }
}

/* модалки */
async function openCalendar(doctorId, startDate) {
    state.selectedDoctor = doctorId;

    const modal = document.getElementById('calendarModal');
    const doctor = state.doctors.find(d => d.id === doctorId);

    document.getElementById('calendarDoctorName').textContent = doctor.full_name_long;
    document.getElementById('calendarDoctorInfo').textContent = `${doctor.specialty}, ${doctor.department}`;

    renderCalendar(doctorId, startDate);
    modal.classList.add('modal--active');
}

function renderCalendar(doctorId, startDate) {
    const grid = document.getElementById('calendarGrid');
    grid.innerHTML = '';

    const days = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
    days.forEach(day => {
        const header = document.createElement('div');
        header.className = 'calendar__day-header';
        header.textContent = day;
        grid.appendChild(header);
    });

    const date = new Date(startDate);
    const year = date.getFullYear();
    const month = date.getMonth();

    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const startDayOfWeek = firstDay.getDay() === 0 ? 6 : firstDay.getDay() - 1;

    for (let i = 0; i < startDayOfWeek; i++) {
        const empty = document.createElement('div');
        empty.className = 'calendar__day calendar__day--empty';
        grid.appendChild(empty);
    }

    for (let day = 1; day <= lastDay.getDate(); day++) {
        const dayDate = new Date(year, month, day);
        const dayDateStr = dayDate.toISOString().split('T')[0];

        const dayEl = document.createElement('div');
        dayEl.className = 'calendar__day calendar__day--available';
        dayEl.innerHTML = `<div class="calendar__day-date">${day}</div>`;

        dayEl.addEventListener('click', () => openTimeSelection(doctorId, dayDateStr));
        grid.appendChild(dayEl);
    }
}

async function openTimeSelection(doctorId, date) {
    const modal = document.getElementById('timeModal');
    const doctor = state.doctors.find(d => d.id === doctorId);

    document.getElementById('timeDoctorName').textContent = doctor.full_name_long;
    document.getElementById('timeDate').textContent = formatDate(date);

    try {
        const response = await fetch(`${API_BASE}schedule.php?doctor_id=${doctorId}&date=${date}`);
        const data = await response.json();

        const timeGrid = document.getElementById('timeGrid');
        timeGrid.innerHTML = '';

        data.times.forEach(time => {
            const slot = document.createElement('div');
            slot.className = 'time-slot';
            slot.textContent = time;
            slot.addEventListener('click', () => bookAppointment(data.slot.id, time));
            timeGrid.appendChild(slot);
        });

        modal.classList.add('modal--active');
    } catch (error) {
        console.error('Ошибка загрузки времени:', error);
    }
}

async function bookAppointment(scheduleId, time) {
    if (!state.currentUser) {
        alert('Войдите в систему, чтобы записаться на приём');
        openLoginModal();
        return;
    }

    try {
        const response = await fetch(`${API_BASE}appointments.php?action=create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ schedule_id: scheduleId })
        });

        const data = await response.json();

        if (data.success) {
            alert('Вы успешно записаны на приём!');
            closeAllModals();
        } else {
            alert(data.error || 'Ошибка при записи');
        }
    } catch (error) {
        console.error('Ошибка записи:', error);
    }
}

/* авторизация */
async function checkAuth() {
    try {
        const response = await fetch(`${API_BASE}auth.php?action=check`);
        const data = await response.json();

        if (data.logged_in) {
            state.currentUser = data.user;
            updateUserBlock();
        }
    } catch (error) {
        console.error('Ошибка проверки авторизации:', error);
    }
}

function updateUserBlock() {
    const userBlock = document.getElementById('userBlock');
    if (state.currentUser) {
        userBlock.innerHTML = `
            <span>${state.currentUser.full_name}</span>
            <button class="btn btn--login" id="logoutBtn">Выйти</button>
        `;
        document.getElementById('logoutBtn').addEventListener('click', logout);
    } else {
        userBlock.innerHTML = '<button class="btn btn--login" id="loginBtn">Войти</button>';
        document.getElementById('loginBtn').addEventListener('click', openLoginModal);
    }
}

async function logout() {
    try {
        await fetch(`${API_BASE}auth.php?action=logout`, { method: 'POST' });
        state.currentUser = null;
        updateUserBlock();
    } catch (error) {
        console.error('Ошибка выхода:', error);
    }
}

function openLoginModal() {
    document.getElementById('loginModal').classList.add('modal--active');
}

/* вспомогательные */
function formatDate(dateStr) {
    const date = new Date(dateStr);
    const options = { day: 'numeric', month: 'long', year: 'numeric' };
    return date.toLocaleDateString('ru-RU', options);
}

function closeAllModals() {
    document.querySelectorAll('.modal').forEach(modal => {
        modal.classList.remove('modal--active');
    });
}

/* обработчики */
function setupEventListeners() {
    document.getElementById('departmentSelect').addEventListener('change', (e) => {
        const dept = e.target.value;
        if (dept) {
            state.selectedDepartment = dept;
            loadSpecialties(dept);
        } else {
            document.getElementById('specialtySelector').style.display = 'none';
            document.getElementById('scheduleSection').style.display = 'none';
        }
    });

    document.getElementById('specialtySelect').addEventListener('change', (e) => {
        const spec = e.target.value;
        if (spec && state.selectedDepartment) {
            state.selectedSpecialty = spec;
            loadDoctors(state.selectedDepartment, spec);
        } else {
            document.getElementById('scheduleSection').style.display = 'none';
        }
    });

    document.getElementById('calendarClose').addEventListener('click', closeAllModals);
    document.getElementById('timeClose').addEventListener('click', closeAllModals);
    document.getElementById('loginClose').addEventListener('click', closeAllModals);

    document.getElementById('visionToggle').addEventListener('click', () => {
        document.body.classList.toggle('vision-impaired');
    });

    document.getElementById('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();

        const login = document.getElementById('loginInput').value;
        const password = document.getElementById('loginPassword').value;

        try {
            const response = await fetch(`${API_BASE}auth.php?action=login`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ login, password })
            });

            const data = await response.json();

            if (data.success) {
                state.currentUser = data.user;
                updateUserBlock();
                closeAllModals();
            } else {
                alert(data.error);
            }
        } catch (error) {
            console.error('Ошибка входа:', error);
        }
    });

    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) { closeAllModals(); }
        });
    });
}