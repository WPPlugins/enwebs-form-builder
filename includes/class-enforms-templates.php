<?php
/**
 * Ready-made forms.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EnForms_Templates {

    private static function f($id, $type, $label, $extra = array()) {
        return array_merge(array('id' => $id, 'type' => $type, 'label' => $label, 'required' => false, 'width' => 'full'), $extra);
    }

    public static function all() {
        $name = self::f('name', 'name', __('Name', 'enwebs-form-builder'), array('required' => true));
        $email = self::f('email', 'email', __('Email', 'enwebs-form-builder'), array('required' => true, 'width' => 'half'));
        $phone = self::f('phone', 'phone', __('Phone', 'enwebs-form-builder'), array('width' => 'half'));
        $consent = self::f('consent', 'consent', __('Privacy', 'enwebs-form-builder'), array('required' => true, 'content' => __('I agree that my data is stored to answer my request.', 'enwebs-form-builder')));
        $templates = array(
            'blank' => array(
                'title' => __('Blank form', 'enwebs-form-builder'),
                'icon' => 'bi-file-earmark-plus',
                'description' => __('Start from scratch.', 'enwebs-form-builder'),
                'fields' => array(),
            ),
            'contact' => array(
                'title' => __('Contact', 'enwebs-form-builder'),
                'icon' => 'bi-envelope-paper',
                'description' => __('Name, email, subject and message.', 'enwebs-form-builder'),
                'fields' => array($name, $email, $phone, self::f('subject', 'text', __('Subject', 'enwebs-form-builder')), self::f('message', 'textarea', __('Message', 'enwebs-form-builder'), array('required' => true, 'rows' => 5)), $consent),
                'settings' => array('confirmation' => array('enabled' => true, 'to' => 'email')),
            ),
            'quote' => array(
                'title' => __('Quote request', 'enwebs-form-builder'),
                'icon' => 'bi-receipt',
                'description' => __('Service, budget, deadline and details.', 'enwebs-form-builder'),
                'fields' => array(
                    $name, $email, $phone,
                    self::f('company', 'text', __('Company', 'enwebs-form-builder'), array('width' => 'half')),
                    self::f('service', 'select', __('Service', 'enwebs-form-builder'), array('required' => true, 'options' => array(__('Web design', 'enwebs-form-builder'), __('Online store', 'enwebs-form-builder'), __('Maintenance', 'enwebs-form-builder'), __('Other', 'enwebs-form-builder')))),
                    self::f('budget', 'radio', __('Budget', 'enwebs-form-builder'), array('options' => array(__('Less than $500', 'enwebs-form-builder'), '$500 – $2,000', '$2,000 – $5,000', __('More than $5,000', 'enwebs-form-builder')))),
                    self::f('deadline', 'date', __('Ideal date', 'enwebs-form-builder'), array('width' => 'half')),
                    self::f('details', 'textarea', __('Tell us about your project', 'enwebs-form-builder'), array('required' => true, 'rows' => 5)),
                    $consent,
                ),
                'settings' => array('submit_text' => __('Request a quote', 'enwebs-form-builder'), 'confirmation' => array('enabled' => true, 'to' => 'email')),
            ),
            'feedback' => array(
                'title' => __('Customer feedback', 'enwebs-form-builder'),
                'icon' => 'bi-emoji-smile',
                'description' => __('Satisfaction, what to improve and recommendation.', 'enwebs-form-builder'),
                'fields' => array(
                    self::f('rating', 'radio', __('How satisfied are you?', 'enwebs-form-builder'), array('required' => true, 'inline' => true, 'options' => array('😞', '😐', '🙂', '😀', '🤩'))),
                    self::f('liked', 'checkbox', __('What did you like?', 'enwebs-form-builder'), array('options' => array(__('Service', 'enwebs-form-builder'), __('Quality', 'enwebs-form-builder'), __('Price', 'enwebs-form-builder'), __('Speed', 'enwebs-form-builder')))),
                    self::f('improve', 'textarea', __('What could we improve?', 'enwebs-form-builder')),
                    self::f('recommend', 'radio', __('Would you recommend us?', 'enwebs-form-builder'), array('inline' => true, 'options' => array(__('Yes', 'enwebs-form-builder'), __('Maybe', 'enwebs-form-builder'), __('No', 'enwebs-form-builder')))),
                    self::f('email', 'email', __('Email (optional)', 'enwebs-form-builder')),
                ),
                'settings' => array('submit_text' => __('Send feedback', 'enwebs-form-builder')),
            ),
            'newsletter' => array(
                'title' => __('Newsletter signup', 'enwebs-form-builder'),
                'icon' => 'bi-megaphone',
                'description' => __('Email and name, ready for a sidebar or footer.', 'enwebs-form-builder'),
                'fields' => array(
                    self::f('first', 'text', __('First name', 'enwebs-form-builder'), array('width' => 'half', 'hide_label' => true, 'placeholder' => __('First name', 'enwebs-form-builder'))),
                    self::f('email', 'email', __('Email', 'enwebs-form-builder'), array('required' => true, 'width' => 'half', 'hide_label' => true, 'placeholder' => __('Your email', 'enwebs-form-builder'))),
                    self::f('consent', 'consent', __('Consent', 'enwebs-form-builder'), array('required' => true, 'content' => __('I want to receive news and offers. I can unsubscribe at any time.', 'enwebs-form-builder'))),
                ),
                'settings' => array('submit_text' => __('Subscribe', 'enwebs-form-builder'), 'success_message' => __('You are in! Check your inbox.', 'enwebs-form-builder'), 'theme' => 'rounded'),
            ),
            'appointment' => array(
                'title' => __('Appointment request', 'enwebs-form-builder'),
                'icon' => 'bi-calendar-check',
                'description' => __('Preferred date, time and reason.', 'enwebs-form-builder'),
                'fields' => array(
                    $name, $email, $phone,
                    self::f('date', 'date', __('Preferred date', 'enwebs-form-builder'), array('required' => true, 'width' => 'half')),
                    self::f('time', 'time', __('Preferred time', 'enwebs-form-builder'), array('width' => 'half')),
                    self::f('reason', 'textarea', __('Reason for the appointment', 'enwebs-form-builder'), array('rows' => 3)),
                    $consent,
                ),
                'settings' => array('submit_text' => __('Request appointment', 'enwebs-form-builder'), 'confirmation' => array('enabled' => true, 'to' => 'email')),
            ),
            'support' => array(
                'title' => __('Support ticket', 'enwebs-form-builder'),
                'icon' => 'bi-life-preserver',
                'description' => __('Priority, product and description of the problem.', 'enwebs-form-builder'),
                'fields' => array(
                    $name, $email,
                    self::f('order', 'text', __('Order or account number', 'enwebs-form-builder'), array('width' => 'half')),
                    self::f('priority', 'select', __('Priority', 'enwebs-form-builder'), array('width' => 'half', 'options' => array(__('Low', 'enwebs-form-builder'), __('Normal', 'enwebs-form-builder'), __('High', 'enwebs-form-builder'), __('Urgent', 'enwebs-form-builder')))),
                    self::f('subject', 'text', __('Subject', 'enwebs-form-builder'), array('required' => true)),
                    self::f('problem', 'textarea', __('Describe the problem', 'enwebs-form-builder'), array('required' => true, 'rows' => 6)),
                    self::f('page', 'hidden', __('Page', 'enwebs-form-builder'), array('default' => '{page_url}')),
                ),
                'settings' => array('submit_text' => __('Open ticket', 'enwebs-form-builder'), 'confirmation' => array('enabled' => true, 'to' => 'email')),
            ),
            'event' => array(
                'title' => __('Event registration', 'enwebs-form-builder'),
                'icon' => 'bi-ticket-perforated',
                'description' => __('Attendee, tickets and dietary needs.', 'enwebs-form-builder'),
                'fields' => array(
                    $name, $email, $phone,
                    self::f('tickets', 'number', __('Number of tickets', 'enwebs-form-builder'), array('required' => true, 'width' => 'half', 'min' => 1, 'max' => 10, 'default' => '1')),
                    self::f('diet', 'checkbox', __('Dietary needs', 'enwebs-form-builder'), array('inline' => true, 'options' => array(__('Vegetarian', 'enwebs-form-builder'), __('Vegan', 'enwebs-form-builder'), __('Gluten free', 'enwebs-form-builder')))),
                    $consent,
                ),
                'settings' => array('submit_text' => __('Register', 'enwebs-form-builder'), 'confirmation' => array('enabled' => true, 'to' => 'email')),
            ),
        );
        /**
         * Filters the form templates.
         *
         * @param array $templates Key => array(title, icon, description, fields, settings?).
         */
        return (array) apply_filters('enforms_templates', $templates);
    }

    /**
     * Create a form from a template. Returns its id.
     */
    public static function create($key) {
        $all = self::all();
        $t = isset($all[$key]) ? $all[$key] : $all['blank'];
        $settings = EnForms_Forms::default_settings();
        if (!empty($t['settings'])) {
            foreach ($t['settings'] as $k => $v) {
                $settings[$k] = is_array($v) && isset($settings[$k]) && is_array($settings[$k]) ? array_merge($settings[$k], $v) : $v;
            }
        }
        if (!empty($settings['notification']['enabled'])) {
            foreach ($t['fields'] as $f) {
                if ($f['type'] === 'email') {
                    $settings['notification']['reply_to'] = $f['id'];
                    break;
                }
            }
        }
        return EnForms_Forms::save(0, $key === 'blank' ? __('Untitled form', 'enwebs-form-builder') : $t['title'], $t['fields'], $settings);
    }
}
