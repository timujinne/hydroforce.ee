# 🔧 WordPress Integration Guide - Hydraulic Cylinder Forms

## 📋 Быстрый старт (5 минут)

### Шаг 1: Добавьте код в functions.php

1. Откройте файл `wordpress-integration-guide.php`
2. Скопируйте код из секции "ШАГИ ИНТЕГРАЦИИ" (строки 20-300)
3. Вставьте в **functions.php** вашей темы WordPress

```php
// В конец файла functions.php добавьте:
// (код из wordpress-integration-guide.php, начиная со строки 20)
```

### Шаг 2: Настройте email получателя

В functions.php найдите эти строки и замените email:

```php
// Русская форма (функция hydroforce_submit_form)
$to = 'sales@hydroforce.ee'; // Ваш email

// Английская форма (функция hydroforce_submit_form_en)
$to = 'sales@hydroforce.ee'; // Ваш email
```

### Шаг 3: Загрузите HTML формы

**Вариант А - Через shortcode (рекомендуется):**

1. Скопируйте `Form_hc.html` и `Form_hc_en.html` в папку вашей темы
2. Создайте новую страницу в WordPress
3. Вставьте shortcode:
   - Для русской: `[hydraulic_form lang="ru"]`
   - Для английской: `[hydraulic_form lang="en"]`

**Вариант Б - Прямая загрузка на сервер:**

1. Загрузите `Form_hc.html` и `Form_hc_en.html` на сервер (например, в `/wp-content/uploads/forms/`)
2. Создайте страницу и добавьте iframe:
```html
<iframe src="/wp-content/uploads/forms/Form_hc_en.html" width="100%" height="2000px" frameborder="0"></iframe>
```

**Вариант В - Создание шаблона страницы:**

1. Создайте файл `template-hydraulic-form.php` в папке темы
2. Добавьте в начало:
```php
<?php
/**
 * Template Name: Hydraulic Form
 */
get_header();
?>
<!-- Вставьте сюда содержимое Form_hc_en.html -->
<?php get_footer(); ?>
```

### Шаг 4: Проверьте работу

1. Откройте страницу с формой
2. Заполните тестовые данные
3. Отправьте форму
4. Проверьте email

---

## 🎯 Три варианта реализации

### ✅ Вариант 1: Custom PHP Handler (РЕКОМЕНДУЮ)

**Преимущества:**
- Полный контроль над функционалом
- Бесплатно
- Можно настроить под любые требования
- Сохранение в БД, интеграция с CRM

**Недостатки:**
- Требует базовых знаний PHP

**Код:** `wordpress-integration-guide.php`

---

### ✅ Вариант 2: Contact Form 7 Plugin

**Преимущества:**
- Очень популярный (5+ млн установок)
- Простой интерфейс
- Много расширений

**Недостатки:**
- Нужно переделать вашу форму под CF7 синтаксис
- Менее гибкая кастомизация дизайна

**Установка:**

1. Установите плагин Contact Form 7
2. Создайте новую форму
3. Используйте готовый шаблон CF7 (см. `contact-form-7-template.txt`)

---

### ✅ Вариант 3: WPForms Plugin

**Преимущества:**
- Визуальный drag-&-drop конструктор
- Красивые шаблоны
- Встроенная защита от спама

**Недостатки:**
- Бесплатная версия ограничена
- PRO версия платная ($49/год)

**Установка:**

1. Установите WPForms Lite
2. Создайте форму через конструктор
3. Импортируйте поля из `wpforms-import.json`

---

## 📧 Настройка надежной отправки email

### Проблема: WordPress не отправляет email

**Решение 1: WP Mail SMTP (рекомендую)**

1. Установите плагин "WP Mail SMTP"
2. Настройте через Gmail или SMTP хостинга
3. Протестируйте отправку

**Решение 2: SendGrid (для высоких нагрузок)**

```php
// Добавьте в functions.php
add_action('phpmailer_init', function($phpmailer) {
    $phpmailer->isSMTP();
    $phpmailer->Host = 'smtp.sendgrid.net';
    $phpmailer->SMTPAuth = true;
    $phpmailer->Port = 587;
    $phpmailer->Username = 'apikey';
    $phpmailer->Password = 'YOUR_SENDGRID_API_KEY';
    $phpmailer->SMTPSecure = 'tls';
    $phpmailer->From = 'noreply@hydroforce.ee';
    $phpmailer->FromName = 'Hydroforce';
});
```

**Решение 3: Использование API почтового сервиса**

См. примеры в `wordpress-integration-guide.php` (строка 350+)

---

## 🛡️ Безопасность

### Защита от спама

**1. Google reCAPTCHA v3 (рекомендую)**

Добавьте в форму:

```html
<script src="https://www.google.com/recaptcha/api.js?render=YOUR_SITE_KEY"></script>
<script>
grecaptcha.ready(function() {
    grecaptcha.execute('YOUR_SITE_KEY', {action: 'submit'}).then(function(token) {
        // Добавьте token в formData
        formDataToSend.append('recaptcha_token', token);
    });
});
</script>
```

В PHP:

```php
function verify_recaptcha($token) {
    $secret = 'YOUR_SECRET_KEY';
    $response = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', array(
        'body' => array(
            'secret' => $secret,
            'response' => $token
        )
    ));

    $result = json_decode(wp_remote_retrieve_body($response));
    return $result->success && $result->score > 0.5;
}
```

**2. Honeypot поле**

Добавьте в форму скрытое поле:

```html
<input type="text" name="website" style="display:none" tabindex="-1" autocomplete="off">
```

В PHP:

```php
if (!empty($_POST['website'])) {
    wp_send_json_error(['message' => 'Spam detected']);
}
```

**3. Rate Limiting**

См. пример в `wordpress-integration-guide.php` (строка 450+)

---

## 💾 Сохранение заявок в базу данных

Код уже включен в `wordpress-integration-guide.php`:

- Функция `hydroforce_save_submission()` - сохраняет в БД
- Функция `hydroforce_admin_menu()` - создает страницу в админке
- Страница просмотра: **WordPress Admin → HC Requests**

---

## 🔔 Уведомления

### Отправка в Telegram

```php
function hydroforce_send_telegram($data) {
    $bot_token = 'YOUR_BOT_TOKEN';
    $chat_id = 'YOUR_CHAT_ID';

    $message = "🔔 Новая заявка!\n\n";
    $message .= "Компания: {$data['company']}\n";
    $message .= "Контакт: {$data['contact_person']}\n";
    $message .= "Email: {$data['email']}\n";

    wp_remote_post("https://api.telegram.org/bot{$bot_token}/sendMessage", [
        'body' => [
            'chat_id' => $chat_id,
            'text' => $message
        ]
    ]);
}
```

Добавьте вызов в `hydroforce_submit_form()`:
```php
if ($sent) {
    hydroforce_send_telegram($form_data); // Добавьте эту строку
    wp_send_json_success(...);
}
```

### Отправка в Slack

```php
function hydroforce_send_slack($data) {
    $webhook_url = 'YOUR_SLACK_WEBHOOK_URL';

    wp_remote_post($webhook_url, [
        'headers' => ['Content-Type' => 'application/json'],
        'body' => json_encode([
            'text' => "🔔 New request from {$data['company']}",
            'attachments' => [[
                'fields' => [
                    ['title' => 'Contact', 'value' => $data['contact_person'], 'short' => true],
                    ['title' => 'Email', 'value' => $data['email'], 'short' => true],
                ]
            ]]
        ])
    ]);
}
```

---

## 🔗 Интеграция с CRM

### Bitrix24

```php
function hydroforce_bitrix24_lead($data) {
    $webhook = 'https://your-domain.bitrix24.ru/rest/1/xxxxx/crm.lead.add.json';

    wp_remote_post($webhook, [
        'body' => json_encode([
            'fields' => [
                'TITLE' => 'HC Request: ' . $data['company'],
                'NAME' => $data['contact_person'],
                'EMAIL' => [['VALUE' => $data['email'], 'VALUE_TYPE' => 'WORK']],
                'PHONE' => [['VALUE' => $data['phone'], 'VALUE_TYPE' => 'WORK']],
                'COMMENTS' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            ]
        ]),
        'headers' => ['Content-Type' => 'application/json']
    ]);
}
```

### AmoCRM

```php
function hydroforce_amocrm_lead($data) {
    $subdomain = 'your-subdomain';
    $access_token = 'YOUR_ACCESS_TOKEN';

    wp_remote_post("https://{$subdomain}.amocrm.ru/api/v4/leads", [
        'headers' => [
            'Authorization' => "Bearer {$access_token}",
            'Content-Type' => 'application/json'
        ],
        'body' => json_encode([[
            'name' => 'HC: ' . $data['company'],
            'price' => 0,
            'custom_fields_values' => [
                ['field_code' => 'EMAIL', 'values' => [['value' => $data['email']]]],
                ['field_code' => 'PHONE', 'values' => [['value' => $data['phone']]]]
            ]
        ]])
    ]);
}
```

---

## 📊 Аналитика и отслеживание

### Google Analytics 4

Добавьте в JavaScript формы (после успешной отправки):

```javascript
// После успешной отправки
if (result.success) {
    // Google Analytics Event
    if (typeof gtag !== 'undefined') {
        gtag('event', 'form_submission', {
            'event_category': 'Forms',
            'event_label': 'Hydraulic Cylinder Form',
            'value': 1
        });
    }

    // Facebook Pixel
    if (typeof fbq !== 'undefined') {
        fbq('track', 'Lead', {
            content_name: 'Hydraulic Cylinder Form'
        });
    }

    successMsg.style.display = 'block';
}
```

---

## 🧪 Тестирование

### Checklist перед запуском:

- [ ] Email отправляется корректно
- [ ] Формат письма читаемый
- [ ] Все обязательные поля валидируются
- [ ] Email валидация работает
- [ ] Форма сбрасывается после отправки
- [ ] Loading индикатор показывается
- [ ] Сообщения об успехе/ошибке корректны
- [ ] Мобильная версия работает
- [ ] Защита от спама активна
- [ ] Данные сохраняются в БД (если включено)

### Тестовые данные:

```
Company: Test Company Ltd
Contact: John Doe
Email: test@example.com
Phone: +372 5555 5555
Purpose: Testing form submission
Working Pressure: 250
Max Pressure: 350
Stroke: 500
Bore: 80
Rod: 45
Quantity: 1
```

---

## ❓ FAQ / Troubleshooting

### Q: Форма не отправляет email

**A:** Проверьте:
1. Настройки SMTP (установите WP Mail SMTP)
2. Логи ошибок WordPress (wp-content/debug.log)
3. Проверьте spam фильтры получателя
4. Тестируйте через WP Mail SMTP → Email Test

### Q: Ошибка "403 Forbidden" при отправке

**A:** Проблема с nonce. Проверьте:
1. Правильно ли подключен `wp_localize_script`
2. Очистите кэш WordPress
3. Проверьте что формы на правильных страницах

### Q: JavaScript не находит hydroforce_ajax

**A:**
1. Убедитесь что функция `hydroforce_enqueue_scripts()` выполняется
2. Проверьте условие `is_page()` - возможно нужно изменить slug страницы
3. Временно уберите условие для теста

### Q: Как добавить файловые вложения?

**A:** Добавьте в форму:

```html
<input type="file" name="attachment" accept=".pdf,.doc,.docx,.jpg,.png">
```

В PHP обработчике:

```php
$file = $_FILES['attachment'];
$attachments = array(WP_CONTENT_DIR . '/uploads/' . $file['name']);
move_uploaded_file($file['tmp_name'], $attachments[0]);
wp_mail($to, $subject, $message, $headers, $attachments);
```

### Q: Форма отправляется в demo mode, не через WordPress

**A:** Проблема с `hydroforce_ajax`. Решение:
1. Добавьте `wp_enqueue_script('jquery')` в functions.php
2. Измените условие `is_page()` на slug вашей страницы
3. Проверьте консоль браузера на наличие `hydroforce_ajax` object

---

## 📞 Поддержка

Если возникли проблемы:

1. Проверьте консоль браузера (F12 → Console)
2. Проверьте логи WordPress (wp-content/debug.log)
3. Включите debug mode в wp-config.php:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

---

## 🎉 Готово!

После выполнения всех шагов ваши формы будут полностью интегрированы с WordPress и готовы принимать заявки!

**Полезные ссылки:**
- WordPress Codex: https://codex.wordpress.org/
- WP Mail SMTP: https://wordpress.org/plugins/wp-mail-smtp/
- Contact Form 7: https://wordpress.org/plugins/contact-form-7/
- WPForms: https://wordpress.org/plugins/wpforms-lite/
