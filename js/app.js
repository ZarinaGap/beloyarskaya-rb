const API_BASE = 'api/';

const state = {
    specialties: [],
    doctors: [],
    selectedSpecialty: null,
    currentUser: null,
    searchQuery: ''
};

let pendingScheduleId = null;
let pendingTime = null;

document.addEventListener('DOMContentLoaded', function() {
    if (localStorage.getItem('visionMode') === 'on') {
        document.body.classList.add('vision-impaired');
    }
    
    loadSpecialties();
    checkAuth();
    setupEventListeners();
});

async function loadSpecialties() {
    try {
        const response = await fetch(API_BASE + 'doctors.php');
        const data = await response.json();
        state.specialties = data.specialties || [];
        populateSpecialtySelect();
        loadDoctors('all');
    } catch (error) {
        console.error('Ошибка загрузки специальностей:', error);
    }
}

function populateSpecialtySelect() {
    const select = document.getElementById('specialtySelect');
    if (!select) return;
    
    select.innerHTML = '<option value="">-- Все специальности --</option>';
    
    state.specialties.forEach(function(spec) {
        const option = document.createElement('option');
        option.value = spec;
        option.textContent = spec;
        select.appendChild(option);
    });
}

async function loadDoctors(specialty) {
    try {
        let url = API_BASE + 'doctors.php?';
        
        if (specialty && specialty.trim() !== 'all' && specialty.trim() !== '') {
            url += 'specialty=' + encodeURIComponent(specialty.trim());
        } else {
            url += 'specialty=all';
        }
        
        const response = await fetch(url);
        const data = await response.json();
        
        state.doctors = data.doctors || [];
        state.searchQuery = '';
        const searchInput = document.getElementById('doctorSearch');
        if (searchInput) searchInput.value = '';
        renderSchedule();
    } catch (error) {
        console.error('Ошибка загрузки врачей:', error);
    }
}

async function renderSchedule() {
    const grid = document.getElementById('scheduleGrid');
    if (!grid) return;
    grid.innerHTML = '';

    const query = state.searchQuery.toLowerCase();
    const filtered = state.doctors.filter(function(d) {
        return d.full_name_short.toLowerCase().indexOf(query) !== -1;
    });

    if (filtered.length === 0) {
        grid.innerHTML = '<p style="text-align: center; color: var(--text-light); padding: 2rem;">Врачи не найдены</p>';
        return;
    }

    for (var i = 0; i < filtered.length; i++) {
        const doctor = filtered[i];
        const card = createDoctorCard(doctor);
        grid.appendChild(card);
        const slots = await loadDoctorSchedule(doctor.id);
        renderWeekSchedule(card, slots, doctor.id);
    }
}

function createDoctorCard(doctor) {
    const card = document.createElement('div');
    card.className = 'doctor-card';
    card.dataset.doctorId = doctor.id;

    card.innerHTML = '<div class="doctor-card-header">' +
        '<div class="doctor-card-info">' +
            '<div class="doctor-card-name doctor-name-link" data-doctor-id="' + doctor.id + '">' + doctor.full_name_short + '</div>' +
            (doctor.office ? '<div class="doctor-card-office">' + doctor.office + '</div>' : '') +
        '</div>' +
    '</div>' +
    '<div class="schedule-week"></div>';

    return card;
}

async function loadDoctorSchedule(doctorId) {
    try {
        const response = await fetch(API_BASE + 'schedule.php?doctor_id=' + doctorId);
        const data = await response.json();
        return data.slots || [];
    } catch (error) {
        console.error('Ошибка загрузки расписания:', error);
        return [];
    }
}

function renderWeekSchedule(card, slots, doctorId) {
    const weekGrid = card.querySelector('.schedule-week');
    if (!weekGrid) return;

    const days = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
    const slotsByDate = {};
    slots.forEach(function(slot) { slotsByDate[slot.slot_date] = slot; });

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const monday = new Date(today);
    const dayOfWeek = today.getDay();
    const diff = dayOfWeek === 0 ? -6 : 1 - dayOfWeek;
    monday.setDate(today.getDate() + diff);

    for (var i = 0; i < 14; i++) {
        const date = new Date(monday);
        date.setDate(monday.getDate() + i);
        const dateStr = date.getFullYear() + '-' + 
            String(date.getMonth() + 1).padStart(2, '0') + '-' + 
            String(date.getDate()).padStart(2, '0');
        const dayName = days[date.getDay() === 0 ? 6 : date.getDay() - 1];

        const dayEl = document.createElement('div');
        dayEl.className = 'schedule-day';

        const slot = slotsByDate[dateStr];
        const isPast = date < today;

        if (isPast) {
            dayEl.classList.add('schedule-day-empty');
            dayEl.innerHTML = '<div class="schedule-day-date">' + date.getDate() + '.' + String(date.getMonth() + 1).padStart(2, '0') + '</div>' +
                '<div class="schedule-day-time">' + dayName + '</div>' +
                '<div class="schedule-day-places">прошедшая</div>';
        } else if (slot) {
            if (slot.available_places > 0) {
                dayEl.classList.add('schedule-day-available');
                dayEl.innerHTML = '<div class="schedule-day-date">' + date.getDate() + '.' + String(date.getMonth() + 1).padStart(2, '0') + '</div>' +
                    '<div class="schedule-day-time">' + dayName + '</div>' +
                    '<div class="schedule-day-places">Осталось ' + slot.available_places + ' мест</div>';
                dayEl.addEventListener('click', function() { handleSlotClick(doctorId, dateStr); });
            } else {
                dayEl.classList.add('schedule-day-full');
                dayEl.innerHTML = '<div class="schedule-day-date">' + date.getDate() + '.' + String(date.getMonth() + 1).padStart(2, '0') + '</div>' +
                    '<div class="schedule-day-time">' + dayName + '</div>' +
                    '<div class="schedule-day-places">мест нет</div>';
            }
        } else {
            dayEl.classList.add('schedule-day-empty');
            dayEl.innerHTML = '<div class="schedule-day-date">' + date.getDate() + '.' + String(date.getMonth() + 1).padStart(2, '0') + '</div>' +
                '<div class="schedule-day-time">' + dayName + '</div>';
        }

        weekGrid.appendChild(dayEl);
    }
}

function handleSlotClick(doctorId, dateStr) {
    if (!state.currentUser || !state.currentUser.id) {
        openAuthRequiredModal();
        return;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const selectedDate = new Date(dateStr + 'T00:00:00');

    if (selectedDate < today) {
        alert('Нельзя записаться на прошедшую дату');
        return;
    }

    openCalendar(doctorId, dateStr);
}

function openAuthRequiredModal() {
    const modal = document.getElementById('authRequiredModal');
    if (modal) {
        modal.classList.add('modal-active');
    } else {
        window.location.href = 'login.html';
    }
}

function openDoctorInfoModal(doctorId) {
    const doctor = state.doctors.find(function(d) { return d.id === doctorId; });
    if (!doctor) return;

    const modal = document.getElementById('doctorInfoModal');
    if (!modal) return;

    document.getElementById('doctorInfoName').textContent = doctor.full_name_long;
    document.getElementById('doctorInfoSpecialty').textContent = doctor.specialty;
    document.getElementById('doctorInfoDepartment').textContent = doctor.department;
    document.getElementById('doctorInfoCategory').textContent = doctor.category || 'без категории';
    document.getElementById('doctorInfoOffice').textContent = doctor.office || 'не указан';
    document.getElementById('doctorInfoPhone').textContent = doctor.registry_phone || 'не указан';

    const bookBtn = document.getElementById('doctorInfoBookBtn');
    bookBtn.onclick = function() {
        closeAllModals();
        if (!state.currentUser || !state.currentUser.id) {
            openAuthRequiredModal();
            return;
        }
        const today = new Date();
        const todayStr = today.getFullYear() + '-' + 
            String(today.getMonth() + 1).padStart(2, '0') + '-' + 
            String(today.getDate()).padStart(2, '0');
        openCalendar(doctorId, todayStr);
    };

    modal.classList.add('modal-active');
}

async function openCalendar(doctorId, startDate) {
    state.selectedDoctor = doctorId;

    const modal = document.getElementById('calendarModal');
    if (!modal) return;

    const doctor = state.doctors.find(function(d) { return d.id === doctorId; });
    if (!doctor) return;

    document.getElementById('calendarDoctorName').textContent = doctor.full_name_long;
    document.getElementById('calendarDoctorInfo').textContent = doctor.specialty + ', ' + doctor.department;

    const slots = await loadDoctorSchedule(doctorId);
    renderCalendar(doctorId, startDate, slots);
    modal.classList.add('modal-active');
}

function renderCalendar(doctorId, startDate, slots) {
    const grid = document.getElementById('calendarGrid');
    if (!grid) return;
    grid.innerHTML = '';

    const days = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
    days.forEach(function(day) {
        const header = document.createElement('div');
        header.className = 'calendar-day-header';
        header.textContent = day;
        grid.appendChild(header);
    });

    const date = new Date(startDate + 'T00:00:00');
    const year = date.getFullYear();
    const month = date.getMonth();

    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const startDayOfWeek = firstDay.getDay() === 0 ? 6 : firstDay.getDay() - 1;

    for (var i = 0; i < startDayOfWeek; i++) {
        const empty = document.createElement('div');
        empty.className = 'calendar-day calendar-day-empty';
        grid.appendChild(empty);
    }

    const slotsByDate = {};
    slots.forEach(function(slot) { slotsByDate[slot.slot_date] = slot; });

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    for (var day = 1; day <= lastDay.getDate(); day++) {
        const dayDate = new Date(year, month, day);
        const dayDateStr = dayDate.getFullYear() + '-' + 
            String(dayDate.getMonth() + 1).padStart(2, '0') + '-' + 
            String(dayDate.getDate()).padStart(2, '0');
        const slot = slotsByDate[dayDateStr];
        const isPast = dayDate < today;

        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day';

        if (isPast) {
            dayEl.classList.add('calendar-day-empty');
            dayEl.innerHTML = '<div class="calendar-day-date">' + day + '</div>' +
                '<div class="calendar-day-places">прошедшая</div>';
        } else if (slot) {
            dayEl.classList.add('calendar-day-available');
            dayEl.innerHTML = '<div class="calendar-day-date">' + day + '</div>' +
                '<div class="calendar-day-places">Осталось ' + slot.available_places + ' мест</div>';
            dayEl.addEventListener('click', function() { openTimeSelection(doctorId, dayDateStr); });
        } else {
            dayEl.classList.add('calendar-day-empty');
            dayEl.innerHTML = '<div class="calendar-day-date">' + day + '</div>';
        }

        grid.appendChild(dayEl);
    }
}

async function openTimeSelection(doctorId, date) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const selectedDate = new Date(date + 'T00:00:00');

    if (selectedDate < today) {
        alert('Нельзя записаться на прошедшую дату');
        return;
    }

    const modal = document.getElementById('timeModal');
    if (!modal) return;

    const doctor = state.doctors.find(function(d) { return d.id === doctorId; });
    if (!doctor) return;

    document.getElementById('timeDoctorName').textContent = doctor.full_name_long;
    document.getElementById('timeDate').textContent = formatDate(date);

    try {
        const response = await fetch(API_BASE + 'schedule.php?doctor_id=' + doctorId + '&date=' + date);
        const data = await response.json();

        if (data.error) {
            alert(data.error);
            return;
        }

        const timeGrid = document.getElementById('timeGrid');
        if (!timeGrid) return;
        timeGrid.innerHTML = '';

        data.times.forEach(function(t) {
    const slot = document.createElement('div');
    slot.className = 'time-slot';
    if (t.free <= 0) {
        slot.classList.add('time-slot-disabled');
        slot.textContent = t.time + ' (нет мест)';
    } else {
        slot.textContent = t.time;
        slot.addEventListener('click', function() {
            pendingScheduleId = t.schedule_id;
            pendingTime = t.time;
            openPatientSelectModal();
        });
    }
    timeGrid.appendChild(slot);
});

        modal.classList.add('modal-active');
    } catch (error) {
        console.error('Ошибка загрузки времени:', error);
    }
}

function openPatientSelectModal() {
    const modal = document.getElementById('patientSelectModal');
    if (modal) modal.classList.add('modal-active');
}

async function bookAppointment(scheduleId, time, patientData) {
    if (!state.currentUser || !state.currentUser.id) {
        openAuthRequiredModal();
        return;
    }

    try {
        const body = { schedule_id: scheduleId };
if (patientData) {
    body.child_full_name = patientData.full_name;
    body.child_oms = patientData.oms;
    body.child_birth_year = patientData.birth_year;
}

        const response = await fetch(API_BASE + 'appointments.php?action=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });

        const data = await response.json();

        if (data.success) {
    alert('Вы успешно записаны на приём!');
    closeAllModals();
    // Перезагружаем расписание с сервера (не из кеша!)
    state.doctors = [];
    await loadSpecialties();
} else {
            alert(data.error || 'Ошибка при записи');
        }
    } catch (error) {
        console.error('Ошибка записи:', error);
    }
}
async function checkAuth() {
    try {
        const response = await fetch(API_BASE + 'auth.php?action=check');
        const data = await response.json();

        if (data.logged_in && data.user && data.user.id) {
            state.currentUser = data.user;
        } else {
            state.currentUser = null;
        }
        updateUserBlock();
    } catch (error) {
        console.error('Ошибка проверки авторизации:', error);
        state.currentUser = null;
        updateUserBlock();
    }
}

function updateUserBlock() {
    const userBlock = document.getElementById('userBlock');
    if (!userBlock) return;

    const currentPage = window.location.pathname.split('/').pop();
    const isContactsPage = (currentPage === 'contacts.html');
    const contactsBtn = isContactsPage ? '' :
        '<a href="contacts.html" class="btn btn-login" style="margin-left: 0.5rem;">Контакты</a>';

    if (state.currentUser && state.currentUser.id) {
        const isDoctorCabinet = (currentPage === 'doctor-cabinet.html');
        const isPatientCabinet = (currentPage === 'cabinet.html');

        if (isDoctorCabinet) {
            userBlock.innerHTML = '<span style="margin-right: 1rem;">' + state.currentUser.full_name + '</span>' +
                '<button class="btn btn-login" id="logoutBtn">Выйти</button>';
        } else if (isPatientCabinet) {
            userBlock.innerHTML = '<span style="margin-right: 1rem;">' + state.currentUser.full_name + '</span>' +
                '<a href="index.php" class="btn btn-login">Главная</a>' +
                contactsBtn +
                '<button class="btn btn-login" id="logoutBtn">Выйти</button>';
        } else {
            let cabinetLink = 'cabinet.html';
            let cabinetText = 'Кабинет';

            if (state.currentUser.role === 'doctor') {
                cabinetLink = 'doctor-cabinet.html';
                cabinetText = 'Мои пациенты';
            }

            userBlock.innerHTML = '<span style="margin-right: 1rem;">' + state.currentUser.full_name + '</span>' +
                '<a href="' + cabinetLink + '" class="btn btn-login">' + cabinetText + '</a>' +
                contactsBtn +
                '<button class="btn btn-login" id="logoutBtn">Выйти</button>';
        }

        document.getElementById('logoutBtn').addEventListener('click', logout);
    } else {
        userBlock.innerHTML = '<button class="btn btn-login" id="loginBtn">Войти</button>' + contactsBtn;
        document.getElementById('loginBtn').addEventListener('click', function() {
            window.location.href = 'login.html';
        });
    }
}

async function logout() {
    try {
        await fetch(API_BASE + 'auth.php?action=logout', { method: 'POST' });
        state.currentUser = null;
        updateUserBlock();
        window.location.href = 'index.php';
    } catch (error) {
        console.error('Ошибка выхода:', error);
    }
}

function formatDate(dateStr) {
    const date = new Date(dateStr + 'T00:00:00');
    const options = { day: 'numeric', month: 'long', year: 'numeric' };
    return date.toLocaleDateString('ru-RU', options);
}

function closeAllModals() {
    document.querySelectorAll('.modal').forEach(function(modal) {
        modal.classList.remove('modal-active');
    });
}

function setupEventListeners() {
    // Генерация годов рождения ребёнка (от текущего-6 до 2000)
const yearSel = document.getElementById('childBirthYear');
if (yearSel) {
    const cur = new Date().getFullYear();
    for (let y = cur - 6; y >= 2000; y--) {
        const opt = document.createElement('option');
        opt.value = y;
        opt.textContent = y;
        yearSel.appendChild(opt);
    }
}
    const specSelect = document.getElementById('specialtySelect');
    if (specSelect) {
        specSelect.addEventListener('change', function(e) {
            const spec = e.target.value || 'all';
            state.selectedSpecialty = spec;
            loadDoctors(spec);
        });
    }

    const doctorSearch = document.getElementById('doctorSearch');
    if (doctorSearch) {
        doctorSearch.addEventListener('input', function(e) {
            state.searchQuery = e.target.value;
            renderSchedule();
        });
    }

    ['calendarClose', 'timeClose', 'loginClose', 'patientSelectClose', 'childFormClose', 'authRequiredClose', 'doctorInfoClose'].forEach(function(id) {
        const btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', closeAllModals);
    });

    const visionToggle = document.getElementById('visionToggle');
    if (visionToggle) {
        visionToggle.addEventListener('click', function() {
            document.body.classList.toggle('vision-impaired');
            if (document.body.classList.contains('vision-impaired')) {
                localStorage.setItem('visionMode', 'on');
            } else {
                localStorage.setItem('visionMode', 'off');
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('doctor-name-link')) {
            const doctorId = parseInt(e.target.dataset.doctorId);
            openDoctorInfoModal(doctorId);
        }
    });

    const bookForSelf = document.getElementById('bookForSelf');
    if (bookForSelf) {
        bookForSelf.addEventListener('click', function() {
            closeAllModals();
            bookAppointment(pendingScheduleId, pendingTime);
        });
    }

    const bookForChild = document.getElementById('bookForChild');
    if (bookForChild) {
        bookForChild.addEventListener('click', function() {
            const patientModal = document.getElementById('patientSelectModal');
            if (patientModal) patientModal.classList.remove('modal-active');
            const childModal = document.getElementById('childFormModal');
            if (childModal) childModal.classList.add('modal-active');
        });
    }

const childForm = document.getElementById('childForm');
if (childForm) {
    childForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const nameInput = document.getElementById('childFullName');
        const omsInput = document.getElementById('childOms');
        const yearInput = document.getElementById('childBirthYear');

        const fullName = nameInput ? nameInput.value.trim() : '';
        const oms = omsInput ? omsInput.value.trim() : '';
        const year = yearInput ? yearInput.value : '';

        if (!fullName || !/^[А-Яа-яЁё\s\-]+$/u.test(fullName)) {
            const err = document.getElementById('errChildName');
            if (err) err.textContent = 'Только буквы кириллицы';
            return;
        }
        if (omsInput && oms.length !== 16) {
            const err = document.getElementById('errChildOms');
            if (err) err.textContent = 'Ровно 16 цифр';
            return;
        }
        if (!year) {
            const err = document.getElementById('errChildYear');
            if (err) err.textContent = 'Выберите год рождения';
            return;
        }

        closeAllModals();
        bookAppointment(pendingScheduleId, pendingTime, { full_name: fullName, oms: oms, birth_year: year });
    });
}

    const childFullName = document.getElementById('childFullName');
    if (childFullName) {
        childFullName.addEventListener('input', function(e) {
            const err = document.getElementById('errChildName');
            if (err) {
                err.textContent = (e.target.value && !/^[А-Яа-яЁё\s\-]+$/u.test(e.target.value)) ? 'Только буквы кириллицы' : '';
            }
        });
    }

    const childOms = document.getElementById('childOms');
    if (childOms) {
        childOms.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '').slice(0, 16);
            const err = document.getElementById('errChildOms');
            if (err) {
                err.textContent = (e.target.value.length > 0 && e.target.value.length < 16) ? 'Введено ' + e.target.value.length + ' из 16 цифр' : '';
            
            }
        });
    }

    document.querySelectorAll('.modal').forEach(function(modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) closeAllModals();
        });
    });
}