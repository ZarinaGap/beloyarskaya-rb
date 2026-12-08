<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Электронная регистратура — Белоярская районная больница</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header">
        <div class="header-logo">
            <img src="assets/logo.png" alt="Белоярская районная больница" class="logo">
        </div>
        <h1 class="header-title">Электронная регистратура</h1>
        <div class="header-actions">
            <button class="btn btn-vision" id="visionToggle" title="Версия для слабовидящих">👁</button>
            <div class="header-user" id="userBlock">
                <button class="btn btn-login" id="loginBtn">Войти</button>
            </div>
        </div>
    </header>

    <main class="main">
        <section class="selector" id="departmentSelector">
            <h2 class="selector-title">Выберите подразделение</h2>
            <select class="selector-dropdown" id="departmentSelect">
                <option value="">-- Выберите --</option>
            </select>
        </section>

        <section class="selector" id="specialtySelector" style="display: none;">
            <h2 class="selector-title">Выберите специальность</h2>
            <select class="selector-dropdown" id="specialtySelect">
                <option value="">-- Выберите --</option>
            </select>
        </section>

        <section class="schedule" id="scheduleSection" style="display: none;">
            <h2 class="schedule-title">Расписание приёма</h2>
            <input type="text" class="form-input search-input" id="doctorSearch" placeholder="Поиск врача по фамилии...">
            <div class="schedule-grid" id="scheduleGrid"></div>
            <div class="legend">
                <div class="legend-item"><span class="legend-color legend-available"></span> Свободно</div>
                <div class="legend-item"><span class="legend-color legend-full"></span> Мест нет</div>
                <div class="legend-item"><span class="legend-color legend-empty"></span> Выходной</div>
            </div>
        </section>
    </main>

    <div class="modal" id="doctorInfoModal">
        <div class="modal-content modal-small">
            <button class="modal-close" id="doctorInfoClose">✕</button>
            <h3 class="modal-title" id="doctorInfoName"></h3>
            <div class="doctor-info-row"><strong>Специальность:</strong> <span id="doctorInfoSpecialty"></span></div>
            <div class="doctor-info-row"><strong>Подразделение:</strong> <span id="doctorInfoDepartment"></span></div>
            <div class="doctor-info-row"><strong>Категория:</strong> <span id="doctorInfoCategory"></span></div>
            <div class="doctor-info-row"><strong>Кабинет:</strong> <span id="doctorInfoOffice"></span></div>
            <div class="doctor-info-row"><strong>Телефон регистратуры:</strong> <span id="doctorInfoPhone"></span></div>
            <button class="btn btn-primary btn-full" id="doctorInfoBookBtn">Записаться на приём</button>
        </div>
    </div>

    <div class="modal" id="calendarModal">
        <div class="modal-content">
            <button class="modal-close" id="calendarClose">✕</button>
            <h3 class="modal-title" id="calendarDoctorName"></h3>
            <p class="modal-subtitle" id="calendarDoctorInfo"></p>
            <div class="calendar" id="calendarGrid"></div>
        </div>
    </div>

    <div class="modal" id="timeModal">
        <div class="modal-content">
            <button class="modal-close" id="timeClose">✕</button>
            <h3 class="modal-title" id="timeDoctorName"></h3>
            <p class="modal-subtitle" id="timeDate"></p>
            <h4 class="time-title">Выберите время</h4>
            <div class="time-grid" id="timeGrid"></div>
        </div>
    </div>

    <div class="modal" id="patientSelectModal">
        <div class="modal-content modal-small">
            <button class="modal-close" id="patientSelectClose">✕</button>
            <h3 class="modal-title">На кого записать?</h3>
            <div class="patient-select-buttons">
                <button class="btn btn-primary" id="bookForSelf">На себя</button>
                <button class="btn btn-login" id="bookForChild">На ребёнка</button>
            </div>
        </div>
    </div>

    <div class="modal" id="childFormModal">
        <div class="modal-content modal-small">
            <button class="modal-close" id="childFormClose">✕</button>
            <h3 class="modal-title">Данные ребёнка</h3>
            <form class="form" id="childForm">
                <div class="form-group">
                    <label class="form-label">ФИО ребёнка</label>
                    <input type="text" class="form-input" id="childFullName" required>
                    <span class="form-error" id="errChildName"></span>
                </div>
                <div class="form-group">
                    <label class="form-label">Полис ОМС ребёнка (16 цифр)</label>
                    <input type="text" class="form-input" id="childOms" maxlength="16" required>
                    <span class="form-error" id="errChildOms"></span>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Записать</button>
            </form>
        </div>
    </div>

    <div class="modal" id="authRequiredModal">
        <div class="modal-content modal-small">
            <button class="modal-close" id="authRequiredClose">✕</button>
            <h3 class="modal-title">Войдите в систему</h3>
            <p class="modal-subtitle">Чтобы записаться на приём, необходимо авторизоваться</p>
            <div class="auth-buttons">
                <a href="login.html" class="btn btn-primary">Войти</a>
                <a href="register.html" class="btn btn-login">Регистрация</a>
            </div>
        </div>
    </div>

    <script src="js/app.js"></script>
</body>
</html>