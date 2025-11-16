<?php
/**
 * WORDPRESS INTEGRATION GUIDE FOR HYDRAULIC CYLINDER FORMS
 * =========================================================
 *
 * Руководство по интеграции форм Form_hc.html и Form_hc_en.html в WordPress
 *
 * УСТАНОВКА:
 * 1. Скопируйте код из секции "ШАГИ ИНТЕГРАЦИИ" в functions.php вашей темы
 * 2. Настройте email адреса получателей
 * 3. Загрузите HTML формы на сервер или встройте в шаблон страницы
 * 4. Готово!
 */

// ============================================================================
// ШАГИ ИНТЕГРАЦИИ - ДОБАВЬТЕ В functions.php ВАШЕЙ ТЕМЫ
// ============================================================================

/**
 * ШАГ 1: Регистрация AJAX обработчиков
 * -------------------------------------
 * Эти функции регистрируют обработчики для WordPress AJAX
 */
function hydroforce_enqueue_scripts() {
    // Подключаем скрипты только на страницах с формами
    if (is_page('hydraulic-cylinder-form') || is_page('forma-gidrocilindra')) {

        // Передаем WordPress AJAX URL и nonce в JavaScript
        wp_localize_script('jquery', 'hydroforce_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('hydroforce_form_nonce')
        ));
    }
}
add_action('wp_enqueue_scripts', 'hydroforce_enqueue_scripts');

/**
 * ШАГ 2: Обработчик для русской формы
 * ------------------------------------
 */
function hydroforce_submit_form() {
    // Проверка nonce для безопасности
    check_ajax_referer('hydroforce_form_nonce', 'security');

    // Получаем данные формы
    $form_data = json_decode(stripslashes($_POST['form_data']), true);

    // Валидация обязательных полей
    $required_fields = ['company', 'contact_person', 'email', 'phone', 'date'];
    foreach ($required_fields as $field) {
        if (empty($form_data[$field])) {
            wp_send_json_error(array(
                'message' => 'Пожалуйста, заполните все обязательные поля.'
            ));
            return;
        }
    }

    // Валидация email
    if (!is_email($form_data['email'])) {
        wp_send_json_error(array(
            'message' => 'Некорректный email адрес.'
        ));
        return;
    }

    // Формирование email
    $to = get_option('admin_email'); // Email администратора
    // Или укажите конкретный email: $to = 'sales@hydroforce.ee';

    $subject = 'Новая заявка на гидроцилиндр - ' . sanitize_text_field($form_data['company']);

    $message = hydroforce_format_email($form_data, 'ru');

    // Заголовки письма
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        'Reply-To: ' . sanitize_email($form_data['email'])
    );

    // Отправка email
    $sent = wp_mail($to, $subject, $message, $headers);

    if ($sent) {
        // Сохранение в базу данных (опционально)
        hydroforce_save_submission($form_data, 'ru');

        wp_send_json_success(array(
            'message' => 'Спасибо! Ваша заявка успешно отправлена. Мы свяжемся с вами в ближайшее время.'
        ));
    } else {
        wp_send_json_error(array(
            'message' => 'Ошибка отправки. Пожалуйста, попробуйте позже или свяжитесь с нами по телефону.'
        ));
    }
}
add_action('wp_ajax_submit_hydraulic_form', 'hydroforce_submit_form');
add_action('wp_ajax_nopriv_submit_hydraulic_form', 'hydroforce_submit_form');

/**
 * ШАГ 3: Обработчик для английской формы
 * ---------------------------------------
 */
function hydroforce_submit_form_en() {
    check_ajax_referer('hydroforce_form_nonce', 'security');

    $form_data = json_decode(stripslashes($_POST['form_data']), true);

    // Validation
    $required_fields = ['company', 'contact_person', 'email', 'phone', 'date'];
    foreach ($required_fields as $field) {
        if (empty($form_data[$field])) {
            wp_send_json_error(array(
                'message' => 'Please fill in all required fields.'
            ));
            return;
        }
    }

    if (!is_email($form_data['email'])) {
        wp_send_json_error(array(
            'message' => 'Invalid email address.'
        ));
        return;
    }

    $to = get_option('admin_email');
    $subject = 'New Hydraulic Cylinder Request - ' . sanitize_text_field($form_data['company']);
    $message = hydroforce_format_email($form_data, 'en');

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>',
        'Reply-To: ' . sanitize_email($form_data['email'])
    );

    $sent = wp_mail($to, $subject, $message, $headers);

    if ($sent) {
        hydroforce_save_submission($form_data, 'en');

        wp_send_json_success(array(
            'message' => 'Thank you! Your request has been successfully submitted. We will contact you soon.'
        ));
    } else {
        wp_send_json_error(array(
            'message' => 'Submission error. Please try again later or contact us by phone.'
        ));
    }
}
add_action('wp_ajax_submit_hydraulic_form_en', 'hydroforce_submit_form_en');
add_action('wp_ajax_nopriv_submit_hydraulic_form_en', 'hydroforce_submit_form_en');

/**
 * ШАГ 4: Форматирование email сообщения
 * --------------------------------------
 */
function hydroforce_format_email($data, $lang = 'ru') {
    $labels = array(
        'ru' => array(
            'title' => 'Новая заявка на гидравлический цилиндр',
            'company' => 'Компания',
            'contact_person' => 'Контактное лицо',
            'email' => 'Email',
            'phone' => 'Телефон',
            'date' => 'Дата заполнения',
            'purpose' => 'Назначение',
            'cylinder_type' => 'Тип гидроцилиндра',
            'working_medium' => 'Рабочая среда',
            'working_pressure' => 'Рабочее давление (бар)',
            'max_pressure' => 'Максимальное давление (бар)',
            'stroke' => 'Ход поршня (мм)',
            'bore' => 'Диаметр поршня (мм)',
            'rod' => 'Диаметр штока (мм)',
            'quantity' => 'Количество (шт.)',
        ),
        'en' => array(
            'title' => 'New Hydraulic Cylinder Request',
            'company' => 'Company',
            'contact_person' => 'Contact Person',
            'email' => 'Email',
            'phone' => 'Phone',
            'date' => 'Date',
            'purpose' => 'Application',
            'cylinder_type' => 'Cylinder Type',
            'working_medium' => 'Working Fluid',
            'working_pressure' => 'Working Pressure (bar)',
            'max_pressure' => 'Maximum Pressure (bar)',
            'stroke' => 'Stroke Length (mm)',
            'bore' => 'Bore Diameter (mm)',
            'rod' => 'Rod Diameter (mm)',
            'quantity' => 'Quantity (pcs)',
        )
    );

    $l = $labels[$lang];

    // HTML шаблон письма
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 800px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #01577d 0%, #0a6a94 100%); color: white; padding: 20px; text-align: center; }
            .content { background: #f8f9fa; padding: 30px; }
            .section { margin-bottom: 30px; background: white; padding: 20px; border-radius: 8px; }
            .section-title { color: #01577d; font-size: 18px; font-weight: bold; margin-bottom: 15px; border-bottom: 2px solid #bc3636; padding-bottom: 10px; }
            .field { margin-bottom: 10px; }
            .field-label { font-weight: 600; color: #555; }
            .field-value { color: #333; margin-left: 10px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>' . esc_html($l['title']) . '</h1>
            </div>
            <div class="content">
                <div class="section">
                    <div class="section-title">' . ($lang == 'ru' ? 'Контактная информация' : 'Contact Information') . '</div>
                    <div class="field"><span class="field-label">' . esc_html($l['company']) . ':</span> <span class="field-value">' . esc_html($data['company']) . '</span></div>
                    <div class="field"><span class="field-label">' . esc_html($l['contact_person']) . ':</span> <span class="field-value">' . esc_html($data['contact_person']) . '</span></div>
                    <div class="field"><span class="field-label">' . esc_html($l['email']) . ':</span> <span class="field-value">' . esc_html($data['email']) . '</span></div>
                    <div class="field"><span class="field-label">' . esc_html($l['phone']) . ':</span> <span class="field-value">' . esc_html($data['phone']) . '</span></div>
                    <div class="field"><span class="field-label">' . esc_html($l['date']) . ':</span> <span class="field-value">' . esc_html($data['date']) . '</span></div>
                </div>

                <div class="section">
                    <div class="section-title">' . ($lang == 'ru' ? 'Технические параметры' : 'Technical Parameters') . '</div>
                    <div class="field"><span class="field-label">' . esc_html($l['purpose']) . ':</span> <span class="field-value">' . esc_html($data['purpose']) . '</span></div>
                    ' . (!empty($data['cylinder_type']) ? '<div class="field"><span class="field-label">' . esc_html($l['cylinder_type']) . ':</span> <span class="field-value">' . hydroforce_format_array($data['cylinder_type']) . '</span></div>' : '') . '
                    ' . (!empty($data['working_medium']) ? '<div class="field"><span class="field-label">' . esc_html($l['working_medium']) . ':</span> <span class="field-value">' . hydroforce_format_array($data['working_medium']) . '</span></div>' : '') . '
                    ' . (!empty($data['working_pressure']) ? '<div class="field"><span class="field-label">' . esc_html($l['working_pressure']) . ':</span> <span class="field-value">' . esc_html($data['working_pressure']) . '</span></div>' : '') . '
                    ' . (!empty($data['max_pressure']) ? '<div class="field"><span class="field-label">' . esc_html($l['max_pressure']) . ':</span> <span class="field-value">' . esc_html($data['max_pressure']) . '</span></div>' : '') . '
                    ' . (!empty($data['stroke']) ? '<div class="field"><span class="field-label">' . esc_html($l['stroke']) . ':</span> <span class="field-value">' . esc_html($data['stroke']) . '</span></div>' : '') . '
                    ' . (!empty($data['bore']) ? '<div class="field"><span class="field-label">' . esc_html($l['bore']) . ':</span> <span class="field-value">' . esc_html($data['bore']) . '</span></div>' : '') . '
                    ' . (!empty($data['rod']) ? '<div class="field"><span class="field-label">' . esc_html($l['rod']) . ':</span> <span class="field-value">' . esc_html($data['rod']) . '</span></div>' : '') . '
                    ' . (!empty($data['quantity']) ? '<div class="field"><span class="field-label">' . esc_html($l['quantity']) . ':</span> <span class="field-value">' . esc_html($data['quantity']) . '</span></div>' : '') . '
                </div>

                ' . (!empty($data['additional_info']) ? '
                <div class="section">
                    <div class="section-title">' . ($lang == 'ru' ? 'Дополнительная информация' : 'Additional Information') . '</div>
                    <p>' . nl2br(esc_html($data['additional_info'])) . '</p>
                </div>
                ' : '') . '

                <div class="section" style="background: #f0f8ff; border-left: 4px solid #01577d;">
                    <p style="margin: 0;"><strong>' . ($lang == 'ru' ? 'Полные данные формы:' : 'Complete form data:') . '</strong></p>
                    <pre style="background: white; padding: 15px; border-radius: 4px; overflow-x: auto; font-size: 12px;">' . print_r($data, true) . '</pre>
                </div>
            </div>
        </div>
    </body>
    </html>
    ';

    return $html;
}

/**
 * ШАГ 5: Вспомогательная функция для форматирования массивов
 */
function hydroforce_format_array($value) {
    if (is_array($value)) {
        return esc_html(implode(', ', $value));
    }
    return esc_html($value);
}

/**
 * ШАГ 6: Сохранение заявок в базу данных (ОПЦИОНАЛЬНО)
 * -----------------------------------------------------
 * Если хотите сохранять заявки в БД для истории
 */
function hydroforce_save_submission($data, $lang) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'hydroforce_submissions';

    // Создаем таблицу если её нет
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        submission_date datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        language varchar(2) NOT NULL,
        company varchar(255) NOT NULL,
        contact_person varchar(255) NOT NULL,
        email varchar(100) NOT NULL,
        phone varchar(50) NOT NULL,
        form_data longtext NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // Сохраняем данные
    $wpdb->insert(
        $table_name,
        array(
            'language' => $lang,
            'company' => sanitize_text_field($data['company']),
            'contact_person' => sanitize_text_field($data['contact_person']),
            'email' => sanitize_email($data['email']),
            'phone' => sanitize_text_field($data['phone']),
            'form_data' => json_encode($data, JSON_UNESCAPED_UNICODE)
        )
    );
}

/**
 * ШАГ 7: Добавление страницы администратора для просмотра заявок (ОПЦИОНАЛЬНО)
 * -----------------------------------------------------------------------------
 */
function hydroforce_admin_menu() {
    add_menu_page(
        'Hydraulic Cylinder Requests',
        'HC Requests',
        'manage_options',
        'hydroforce-submissions',
        'hydroforce_submissions_page',
        'dashicons-email-alt',
        30
    );
}
add_action('admin_menu', 'hydroforce_admin_menu');

function hydroforce_submissions_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'hydroforce_submissions';

    $submissions = $wpdb->get_results("SELECT * FROM $table_name ORDER BY submission_date DESC LIMIT 100");

    echo '<div class="wrap">';
    echo '<h1>Hydraulic Cylinder Requests</h1>';

    if ($submissions) {
        echo '<table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr>';
        echo '<th>ID</th><th>Date</th><th>Lang</th><th>Company</th><th>Contact</th><th>Email</th><th>Phone</th><th>Actions</th>';
        echo '</tr></thead>';
        echo '<tbody>';

        foreach ($submissions as $submission) {
            echo '<tr>';
            echo '<td>' . esc_html($submission->id) . '</td>';
            echo '<td>' . esc_html($submission->submission_date) . '</td>';
            echo '<td>' . esc_html($submission->language) . '</td>';
            echo '<td>' . esc_html($submission->company) . '</td>';
            echo '<td>' . esc_html($submission->contact_person) . '</td>';
            echo '<td><a href="mailto:' . esc_attr($submission->email) . '">' . esc_html($submission->email) . '</a></td>';
            echo '<td>' . esc_html($submission->phone) . '</td>';
            echo '<td><a href="#" class="button" onclick="alert(\'' . esc_js($submission->form_data) . '\'); return false;">View Details</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    } else {
        echo '<p>No submissions yet.</p>';
    }

    echo '</div>';
}

// ============================================================================
// ДОПОЛНИТЕЛЬНЫЕ НАСТРОЙКИ
// ============================================================================

/**
 * ОПЦИЯ 1: Отправка копии письма клиенту
 * ---------------------------------------
 * Раскомментируйте если хотите отправлять копию клиенту
 */
/*
function hydroforce_send_customer_copy($customer_email, $data, $lang) {
    $labels = array(
        'ru' => array(
            'subject' => 'Спасибо за вашу заявку - Hydroforce',
            'message' => 'Здравствуйте! Мы получили вашу заявку и свяжемся с вами в ближайшее время.'
        ),
        'en' => array(
            'subject' => 'Thank you for your request - Hydroforce',
            'message' => 'Hello! We have received your request and will contact you soon.'
        )
    );

    $l = $labels[$lang];

    $message = '<p>' . $l['message'] . '</p>';
    $message .= hydroforce_format_email($data, $lang);

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
    );

    wp_mail($customer_email, $l['subject'], $message, $headers);
}
*/

/**
 * ОПЦИЯ 2: Уведомления в Telegram/Slack
 * --------------------------------------
 * Пример отправки уведомления в Telegram
 */
/*
function hydroforce_send_telegram_notification($data, $lang) {
    $bot_token = 'YOUR_BOT_TOKEN';
    $chat_id = 'YOUR_CHAT_ID';

    $message = "🔔 Новая заявка на гидроцилиндр!\n\n";
    $message .= "Компания: {$data['company']}\n";
    $message .= "Контакт: {$data['contact_person']}\n";
    $message .= "Email: {$data['email']}\n";
    $message .= "Телефон: {$data['phone']}\n";

    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage";

    wp_remote_post($url, array(
        'body' => array(
            'chat_id' => $chat_id,
            'text' => $message,
            'parse_mode' => 'HTML'
        )
    ));
}
*/

/**
 * ОПЦИЯ 3: Интеграция с CRM (например, Bitrix24)
 * -----------------------------------------------
 */
/*
function hydroforce_send_to_crm($data) {
    $webhook_url = 'YOUR_CRM_WEBHOOK_URL';

    $crm_data = array(
        'fields' => array(
            'TITLE' => 'Заявка: ' . $data['company'],
            'NAME' => $data['contact_person'],
            'EMAIL' => array(array('VALUE' => $data['email'], 'VALUE_TYPE' => 'WORK')),
            'PHONE' => array(array('VALUE' => $data['phone'], 'VALUE_TYPE' => 'WORK')),
            'COMMENTS' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        )
    );

    wp_remote_post($webhook_url, array(
        'headers' => array('Content-Type' => 'application/json'),
        'body' => json_encode($crm_data)
    ));
}
*/

// ============================================================================
// ИНСТРУКЦИИ ПО РАЗМЕЩЕНИЮ ФОРМ НА СТРАНИЦАХ WORDPRESS
// ============================================================================

/**
 * ВАРИАНТ А: Создание shortcode для вставки формы
 * ------------------------------------------------
 * После добавления этого кода, используйте [hydraulic_form lang="ru"] или [hydraulic_form lang="en"]
 */
function hydroforce_form_shortcode($atts) {
    $atts = shortcode_atts(array(
        'lang' => 'en'
    ), $atts);

    $form_file = ($atts['lang'] == 'ru') ? 'Form_hc.html' : 'Form_hc_en.html';
    $form_path = get_template_directory() . '/' . $form_file;

    if (file_exists($form_path)) {
        ob_start();
        include($form_path);
        return ob_get_clean();
    }

    return '<p>Form not found.</p>';
}
add_shortcode('hydraulic_form', 'hydroforce_form_shortcode');

/**
 * ВАРИАНТ Б: Создание шаблона страницы
 * -------------------------------------
 * 1. Создайте файл template-hydraulic-form.php в папке темы
 * 2. Скопируйте туда содержимое Form_hc.html или Form_hc_en.html
 * 3. При создании страницы выберите этот шаблон в WordPress
 */

/**
 * ВАРИАНТ В: Использование Custom Post Type
 * ------------------------------------------
 * Для создания отдельной страницы форм в админке
 */

// ============================================================================
// НАСТРОЙКА EMAIL (ВАЖНО!)
// ============================================================================

/**
 * Укажите email получателей
 *
 * В функциях hydroforce_submit_form() и hydroforce_submit_form_en()
 * замените строку:
 *     $to = get_option('admin_email');
 * на:
 *     $to = 'sales@hydroforce.ee';
 *
 * Для нескольких получателей:
 *     $to = array('sales@hydroforce.ee', 'manager@hydroforce.ee');
 */

/**
 * Тестирование отправки email
 *
 * Проверьте работу email через WordPress:
 * 1. Установите плагин "WP Mail SMTP" для надежной отправки
 * 2. Настройте SMTP (Gmail, SendGrid, или SMTP вашего хостинга)
 * 3. Протестируйте отправку
 */

// ============================================================================
// БЕЗОПАСНОСТЬ
// ============================================================================

/**
 * Дополнительная защита от спама
 *
 * 1. Google reCAPTCHA v3 - добавьте проверку в AJAX handler
 * 2. Honeypot поле - добавьте скрытое поле в форму
 * 3. Rate limiting - ограничьте количество отправок с одного IP
 */

/**
 * Пример добавления rate limiting
 */
/*
function hydroforce_check_rate_limit() {
    $ip = $_SERVER['REMOTE_ADDR'];
    $transient_key = 'hydroforce_submit_' . md5($ip);

    $submissions = get_transient($transient_key);

    if ($submissions && $submissions >= 3) {
        wp_send_json_error(array(
            'message' => 'Слишком много попыток. Попробуйте позже.'
        ));
        exit;
    }

    set_transient($transient_key, ($submissions ? $submissions + 1 : 1), HOUR_IN_SECONDS);
}
*/

?>
