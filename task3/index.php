<?php
// Параметры подключения к базе данных
$host = 'localhost';
$dbname = 'u68548';  // База данных совпадает с логином
$username = 'u68548'; // Твой логин
$password = '2617912'; // Твой пароль

// Создание подключения к базе данных
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Ошибка подключения: " . $e->getMessage();
    exit();
}

// Обработка отправки формы
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Валидация ФИО
    if (empty($name) || !preg_match("/^[а-яА-ЯёЁa-zA-Z\s]+$/u", $name) || strlen($name) > 150) {
        $errors['name_error'] = 'ФИО должно содержать только буквы и пробелы и быть не длиннее 150 символов';
    }
    
    // Валидация телефона
    $phone = trim($_POST['phone']);
    if (empty($phone) || !preg_match("/^\+?[0-9]{1,15}$/", $phone)) {
        $errors['phone_error'] = 'Неверный формат телефона';
    }

    // Валидация email
    $email = trim($_POST['email']);
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email_error'] = 'Неверный формат e-mail';
    }

    // Валидация даты рождения
    $dob = trim($_POST['dob']);
    if (empty($dob) || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $dob)) {
        $errors['dob_error'] = 'Дата рождения обязательна и должна быть в формате ГГГГ-ММ-ДД';
    }

    // Валидация пола
    $gender = $_POST['gender'] ?? null;
    $allowed_genders = ['male', 'female'];
    if (!$gender || !in_array($gender, $allowed_genders, true)) {
        $errors['gender_error'] = 'Пол не выбран или указан некорректно';
    }

    // Валидация любимых языков программирования
    $languages = $_POST['languages'] ?? [];
    $allowed_languages = ["Pascal", "C", "C++", "JavaScript", "PHP", "Python", "Java", "Haskell", "Clojure", "Prolog", "Scala", "Go"];
    
    if (empty($languages) || array_diff($languages, $allowed_languages)) {
        $errors['languages_error'] = 'Выбран недопустимый язык программирования';
    }

    // Валидация биографии
    $bio = trim($_POST['bio']);
    if (empty($bio)) {
        $errors['bio_error'] = 'Биография обязательна';
    }

    // Проверка флага согласия с контрактом
    $contract = isset($_POST['contract']) ? 1 : 0;

    // Если ошибок нет, записываем данные в базу
    if (empty($errors)) {
        try {
            // Вставка данных в таблицу applications
            $stmt = $pdo->prepare("INSERT INTO applications (full_name, phone, email, birth_date, gender, biography, contract_agreed) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $dob, $gender, $bio, $contract]);

            $application_id = $pdo->lastInsertId();

            // Вставка выбранных языков программирования
            $stmt = $pdo->prepare("SELECT id FROM programming_languages WHERE name = ?");
            $insertStmt = $pdo->prepare("INSERT INTO applications_languages (application_id, language_id) VALUES (?, ?)");
            
            foreach ($languages as $language) {
                $stmt->execute([$language]);
                $language_id = $stmt->fetchColumn(); // Получаем ID языка программирования
            
                if ($language_id !== false) { // Проверяем, найден ли язык
                    $insertStmt->execute([$application_id, $language_id]); // Вставляем в таблицу
                } else {
                    echo "Ошибка: язык '$language' не найден в базе.<br>";
                }
            }

            echo "Данные успешно сохранены!";
        } catch (PDOException $e) {
            echo "Ошибка записи в базу данных: " . $e->getMessage();
        }
    }
}