<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prendre Rendez-vous - Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #D32F2F;
            --primary-dark: #b71c1c;
            --success: #10B981;
            --white: #FFFFFF;
            --light: #F3F4F6;
            --text: #374151;
            --text-light: #6B7280;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            background: var(--white);
            padding: 40px 20px;
            border-radius: 16px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .header h1 {
            color: var(--primary);
            font-size: 2.5em;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .header p {
            color: var(--text-light);
            font-size: 1.1em;
        }

        .card {
            background: var(--white);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }

        .step-indicator::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #E5E7EB;
            z-index: 0;
        }

        .step {
            flex: 1;
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .step-number {
            width: 40px;
            height: 40px;
            background: #E5E7EB;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-bottom: 8px;
            transition: 0.3s;
        }

        .step.active .step-number {
            background: var(--primary);
            color: white;
        }

        .step.completed .step-number {
            background: var(--success);
            color: white;
        }

        .step-label {
            font-size: 14px;
            color: var(--text-light);
        }

        .step.active .step-label {
            color: var(--primary);
            font-weight: 600;
        }

        .form-section {
            display: none;
        }

        .form-section.active {
            display: block;
            animation: fadeIn 0.4s;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text);
            font-size: 14px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            font-size: 15px;
            transition: 0.3s;
            font-family: inherit;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(211, 47, 47, 0.1);
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin-top: 20px;
        }

        .calendar-header {
            text-align: center;
            font-weight: 600;
            padding: 10px;
            color: var(--text);
            font-size: 14px;
        }

        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.2s;
            font-weight: 500;
        }

        .calendar-day:hover:not(.disabled):not(.past) {
            border-color: var(--primary);
            background: #FFEBEE;
        }

        .calendar-day.selected {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .calendar-day.disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .calendar-day.past {
            opacity: 0.5;
            cursor: not-allowed;
            text-decoration: line-through;
        }

        .calendar-day.empty {
            border: none;
            cursor: default;
        }

        .time-slots {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 20px;
        }

        .time-slot {
            padding: 12px;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: 0.2s;
            font-weight: 500;
        }

        .time-slot:hover:not(.disabled) {
            border-color: var(--primary);
            background: #FFEBEE;
        }

        .time-slot.selected {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .time-slot.disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 14px 24px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(211, 47, 47, 0.3);
        }

        .btn-secondary {
            background: #E5E7EB;
            color: var(--text);
        }

        .btn-secondary:hover {
            background: #D1D5DB;
        }

        .summary-box {
            background: #F9FAFB;
            border: 2px solid #E5E7EB;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #E5E7EB;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .summary-label {
            font-weight: 600;
            color: var(--text-light);
        }

        .summary-value {
            font-weight: 600;
            color: var(--text);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-info {
            background: #DBEAFE;
            color: #1E40AF;
        }

        .alert-success {
            background: #D1FAE5;
            color: #065F46;
        }

        .calendar-month-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .calendar-month-nav h3 {
            color: var(--text);
        }

        .calendar-month-nav button {
            background: #E5E7EB;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            transition: 0.2s;
        }

        .calendar-month-nav button:hover {
            background: var(--primary);
            color: white;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 40px;
        }

        .loading.active {
            display: block;
        }

        .spinner {
            border: 4px solid #E5E7EB;
            border-top: 4px solid var(--primary);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <h1>
                <i class="fa-solid fa-calendar-check"></i>
                Prendre Rendez-vous
            </h1>
            <p>Choisissez la date et l'heure qui vous conviennent</p>
        </div>

        <div class="card">
            <div class="step-indicator">
                <div class="step active" id="step1-indicator">
                    <div class="step-number">1</div>
                    <div class="step-label">Vos informations</div>
                </div>
                <div class="step" id="step2-indicator">
                    <div class="step-number">2</div>
                    <div class="step-label">Date & Heure</div>
                </div>
                <div class="step" id="step3-indicator">
                    <div class="step-number">3</div>
                    <div class="step-label">Confirmation</div>
                </div>
            </div>

            <form id="rdvForm">
                <!-- ÉTAPE 1: Informations personnelles -->
                <div class="form-section active" id="step1">
                    <h2 style="margin-bottom: 20px; color: var(--text);">Vos coordonnées</h2>
                    
                    <div class="form-group">
                        <label>Nom complet *</label>
                        <input type="text" name="nom_client" id="nom_client" required placeholder="Prénom et Nom">
                    </div>

                    <div class="form-group">
                        <label>Courriel *</label>
                        <input type="email" name="email" id="email" required placeholder="exemple@email.com">
                    </div>

                    <div class="form-group">
                        <label>Téléphone *</label>
                        <input type="tel" name="telephone" id="telephone" required placeholder="(000) 000-0000">
                    </div>

                    <div class="form-group">
                        <label>Type de rencontre *</label>
                        <select name="type_rencontre" id="type_rencontre" required>
                            <option value="virtuel">Rencontre virtuelle (Zoom/Teams)</option>
                            <option value="en présentiel, Québec">En présentiel - Québec</option>
                            <option value="en présentiel L'Épiphanie">En présentiel - L'Épiphanie</option>
                            <option value="téléphonique">Téléphonique</option>
                            <option value="Chez le client">Chez le client</option>
                            <option value="Présentiel Usine">Présentiel - Usine Ste-Catherine</option>
                        </select>
                    </div>

                    <div class="form-group" id="adresse-group" style="display:none;">
                        <label>Adresse</label>
                        <textarea name="adresse" id="adresse" rows="3" placeholder="Votre adresse complète"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Conseiller préféré</label>
                        <select name="rdv_avec" id="rdv_avec" required>
                            <option value="Yves Laprise">Yves Laprise</option>
                            <option value="Emanuelle Lambert">Emanuelle Lambert</option>
                            <option value="Katherine Descarreaux">Katherine Descarreaux</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Numéro de soumission (si vous en avez déjà un)</label>
                        <input type="text" name="no_soumission" id="no_soumission" placeholder="Ex: GE-2025-001">
                    </div>

                    <div class="nav-buttons">
                        <button type="button" class="btn btn-primary" onclick="nextStep(1)">
                            Suivant <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>

                <!-- ÉTAPE 2: Choix date et heure -->
                <div class="form-section" id="step2">
                    <h2 style="margin-bottom: 20px; color: var(--text);">Choisissez votre date et heure</h2>
                    
                    <div class="alert alert-info">
                        <i class="fa-solid fa-info-circle"></i>
                        <span>Toutes les heures affichées sont en heure de Québec (EST/EDT)</span>
                    </div>

                    <div class="calendar-month-nav">
                        <button type="button" onclick="changeMonth(-1)"><i class="fa-solid fa-chevron-left"></i></button>
                        <h3 id="current-month">Décembre 2024</h3>
                        <button type="button" onclick="changeMonth(1)"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>

                    <div class="calendar-grid" id="calendar">
                        <!-- Généré par JavaScript -->
                    </div>

                    <div id="time-selection" style="display:none; margin-top: 30px;">
                        <h3 style="margin-bottom: 15px; color: var(--text);">Heures disponibles</h3>
                        <div class="time-slots" id="time-slots">
                            <!-- Généré par JavaScript -->
                        </div>
                    </div>

                    <input type="hidden" name="date_rencontre" id="date_rencontre">
                    <input type="hidden" name="heure_rencontre" id="heure_rencontre">

                    <div class="nav-buttons">
                        <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                            <i class="fa-solid fa-arrow-left"></i> Retour
                        </button>
                        <button type="button" class="btn btn-primary" onclick="nextStep(2)" id="btn-step2" disabled>
                            Suivant <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>

                <!-- ÉTAPE 3: Confirmation -->
                <div class="form-section" id="step3">
                    <h2 style="margin-bottom: 20px; color: var(--text);">Confirmez votre rendez-vous</h2>
                    
                    <div class="summary-box">
                        <div class="summary-item">
                            <span class="summary-label"><i class="fa-solid fa-user"></i> Nom</span>
                            <span class="summary-value" id="summary-nom">-</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label"><i class="fa-solid fa-envelope"></i> Email</span>
                            <span class="summary-value" id="summary-email">-</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label"><i class="fa-solid fa-phone"></i> Téléphone</span>
                            <span class="summary-value" id="summary-tel">-</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label"><i class="fa-solid fa-calendar"></i> Date</span>
                            <span class="summary-value" id="summary-date">-</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label"><i class="fa-solid fa-clock"></i> Heure</span>
                            <span class="summary-value" id="summary-heure">-</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label"><i class="fa-solid fa-video"></i> Type</span>
                            <span class="summary-value" id="summary-type">-</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label"><i class="fa-solid fa-user-tie"></i> Avec</span>
                            <span class="summary-value" id="summary-avec">-</span>
                        </div>
                    </div>

                    <div class="nav-buttons">
                        <button type="button" class="btn btn-secondary" onclick="prevStep(3)">
                            <i class="fa-solid fa-arrow-left"></i> Retour
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-check"></i> Confirmer le rendez-vous
                        </button>
                    </div>
                </div>
            </form>

            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p>Enregistrement de votre rendez-vous...</p>
            </div>
        </div>
    </div>

    <script>
        let currentStep = 1;
        let currentMonth = new Date();
        let selectedDate = null;
        let selectedTime = null;

        // Fuseau horaire Québec
        const TIMEZONE = 'America/Montreal';

        // Afficher/masquer adresse selon type de rencontre
        document.getElementById('type_rencontre').addEventListener('change', function() {
            const adresseGroup = document.getElementById('adresse-group');
            adresseGroup.style.display = (this.value === 'Chez le client') ? 'block' : 'none';
        });

        function nextStep(step) {
            if (step === 1) {
                // Valider les champs
                const form = document.getElementById('rdvForm');
                const inputs = form.querySelectorAll('#step1 input[required], #step1 select[required]');
                let valid = true;
                
                inputs.forEach(input => {
                    if (!input.value) {
                        valid = false;
                        input.focus();
                    }
                });

                if (!valid) {
                    alert('Veuillez remplir tous les champs obligatoires');
                    return;
                }
            }

            if (step === 2) {
                if (!selectedDate || !selectedTime) {
                    alert('Veuillez sélectionner une date et une heure');
                    return;
                }
                updateSummary();
            }

            currentStep++;
            showStep(currentStep);
        }

        function prevStep(step) {
            currentStep--;
            showStep(currentStep);
        }

        function showStep(step) {
            // Masquer toutes les sections
            document.querySelectorAll('.form-section').forEach(s => s.classList.remove('active'));
            
            // Afficher la section actuelle
            document.getElementById('step' + step).classList.add('active');

            // Mettre à jour les indicateurs
            document.querySelectorAll('.step').forEach((s, i) => {
                s.classList.remove('active', 'completed');
                if (i + 1 === step) {
                    s.classList.add('active');
                } else if (i + 1 < step) {
                    s.classList.add('completed');
                }
            });

            // Générer le calendrier pour l'étape 2
            if (step === 2) {
                generateCalendar();
            }
        }

        function generateCalendar() {
            const calendar = document.getElementById('calendar');
            calendar.innerHTML = '';

            // En-têtes des jours
            const days = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
            days.forEach(day => {
                const header = document.createElement('div');
                header.className = 'calendar-header';
                header.textContent = day;
                calendar.appendChild(header);
            });

            // Obtenir le premier jour du mois
            const firstDay = new Date(currentMonth.getFullYear(), currentMonth.getMonth(), 1);
            const lastDay = new Date(currentMonth.getFullYear(), currentMonth.getMonth() + 1, 0);
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            // Mettre à jour le titre du mois
            const monthNames = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
            document.getElementById('current-month').textContent = monthNames[currentMonth.getMonth()] + ' ' + currentMonth.getFullYear();

            // Jours vides avant le 1er
            for (let i = 0; i < firstDay.getDay(); i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day empty';
                calendar.appendChild(emptyDay);
            }

            // Jours du mois
            for (let day = 1; day <= lastDay.getDate(); day++) {
                const dayElement = document.createElement('div');
                dayElement.className = 'calendar-day';
                dayElement.textContent = day;
                
                const currentDate = new Date(currentMonth.getFullYear(), currentMonth.getMonth(), day);
                
                // Désactiver les jours passés
                if (currentDate < today) {
                    dayElement.classList.add('past');
                } 
                // Désactiver les dimanches
                else if (currentDate.getDay() === 0) {
                    dayElement.classList.add('disabled');
                }
                else {
                    dayElement.addEventListener('click', () => selectDate(currentDate, dayElement));
                }

                calendar.appendChild(dayElement);
            }
        }

        function selectDate(date, element) {
            // Désélectionner les autres jours
            document.querySelectorAll('.calendar-day').forEach(d => d.classList.remove('selected'));
            element.classList.add('selected');

            selectedDate = date;
            document.getElementById('date_rencontre').value = formatDate(date);

            // Charger les heures disponibles
            loadTimeSlots(date);
        }

        function loadTimeSlots(date) {
            const timeSlotsContainer = document.getElementById('time-slots');
            const timeSelection = document.getElementById('time-selection');
            
            timeSlotsContainer.innerHTML = '';
            timeSelection.style.display = 'block';

            const conseiller = document.getElementById('rdv_avec').value;

            // Récupérer les créneaux disponibles via AJAX
            fetch('get_disponibilites.php?date=' + formatDate(date) + '&conseiller=' + encodeURIComponent(conseiller))
                .then(r => r.json())
                .then(slots => {
                    if (slots.length === 0) {
                        timeSlotsContainer.innerHTML = '<p style="grid-column: 1/-1; text-align:center; color:#9CA3AF;">Aucune disponibilité pour cette date</p>';
                        return;
                    }

                    slots.forEach(slot => {
                        const timeSlot = document.createElement('div');
                        timeSlot.className = 'time-slot';
                        if (slot.disabled) {
                            timeSlot.classList.add('disabled');
                        }
                        timeSlot.textContent = slot.time;
                        
                        if (!slot.disabled) {
                            timeSlot.addEventListener('click', () => selectTime(slot.time, timeSlot));
                        }
                        
                        timeSlotsContainer.appendChild(timeSlot);
                    });
                })
                .catch(err => {
                    console.error('Erreur:', err);
                    timeSlotsContainer.innerHTML = '<p style="grid-column: 1/-1; text-align:center; color:#EF4444;">Erreur de chargement</p>';
                });
        }

        function selectTime(time, element) {
            document.querySelectorAll('.time-slot').forEach(t => t.classList.remove('selected'));
            element.classList.add('selected');
            
            selectedTime = time;
            document.getElementById('heure_rencontre').value = time;
            document.getElementById('btn-step2').disabled = false;
        }

        function changeMonth(direction) {
            currentMonth = new Date(currentMonth.getFullYear(), currentMonth.getMonth() + direction, 1);
            generateCalendar();
            
            // Cacher la sélection d'heure
            document.getElementById('time-selection').style.display = 'none';
            selectedDate = null;
            selectedTime = null;
            document.getElementById('btn-step2').disabled = true;
        }

        function formatDate(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function formatDateFr(date) {
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            return date.toLocaleDateString('fr-CA', options);
        }

        function updateSummary() {
            document.getElementById('summary-nom').textContent = document.getElementById('nom_client').value;
            document.getElementById('summary-email').textContent = document.getElementById('email').value;
            document.getElementById('summary-tel').textContent = document.getElementById('telephone').value;
            document.getElementById('summary-date').textContent = formatDateFr(selectedDate);
            document.getElementById('summary-heure').textContent = selectedTime;
            document.getElementById('summary-type').textContent = document.getElementById('type_rencontre').options[document.getElementById('type_rencontre').selectedIndex].text;
            document.getElementById('summary-avec').textContent = document.getElementById('rdv_avec').value;
        }

        // Soumission du formulaire
        document.getElementById('rdvForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Afficher le loading
            document.getElementById('step3').style.display = 'none';
            document.getElementById('loading').classList.add('active');

            const formData = new FormData(this);

            fetch('traitement_rdv.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'confirmation_rdv.php?id=' + data.rdv_id;
                } else {
                    alert('Erreur: ' + data.message);
                    document.getElementById('loading').classList.remove('active');
                    document.getElementById('step3').style.display = 'block';
                }
            })
            .catch(err => {
                alert('Erreur de connexion');
                document.getElementById('loading').classList.remove('active');
                document.getElementById('step3').style.display = 'block';
            });
        });

        // Initialiser
        window.addEventListener('DOMContentLoaded', function() {
            generateCalendar();
        });
    </script>

</body>
</html>
