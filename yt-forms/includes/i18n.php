<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

// WordPress gettext for visitor-facing plugin UI. Saved form content is untouched.
function visitor_text(string $source): string {
    return function_exists('__') ? __( $source, 'yt-forms' ) : $source;
}
function visitor_messages(): array {
    $messages=[
        'Verification complete.' => visitor_text('Verification complete.'),
        'Refreshing spam protection…' => visitor_text('Refreshing spam protection…'),
        'Verification timed out. Please try again.' => visitor_text('Verification timed out. Please try again.'),
        'Verification unavailable. Please try again.' => visitor_text('Verification unavailable. Please try again.'),
        'Could not load Cloudflare Turnstile. Please try again.' => visitor_text('Could not load Cloudflare Turnstile. Please try again.'),
        'Security question — focus the form to load' => visitor_text('Security question — focus the form to load'),
        'Loading security question…' => visitor_text('Loading security question…'),
        'Security question unavailable — focus the form to retry' => visitor_text('Security question unavailable — focus the form to retry'),
        'Select at least one option: ' => visitor_text('Select at least one option: '),
        'required field' => visitor_text('required field'),
        'File is empty or too large. Check the per-file limit and 5 MB total limit.' => visitor_text('File is empty or too large. Check the per-file limit and 5 MB total limit.'),
        'Sending…' => visitor_text('Sending…'),
        'Could not load spam protection. Please try again.' => visitor_text('Could not load spam protection. Please try again.'),
        'Please answer the new security question and submit again.' => visitor_text('Please answer the new security question and submit again.'),
        'Verifying…' => visitor_text('Verifying…'),
        'Please complete the spam verification, then try again.' => visitor_text('Please complete the spam verification, then try again.'),
        'Complete the verification before sending.' => visitor_text('Complete the verification before sending.'),
        'Your submission was received, but a follow-up action could not be completed. Please do not submit it again.' => visitor_text('Your submission was received, but a follow-up action could not be completed. Please do not submit it again.'),
        'Spam verification failed or expired. Please complete a new verification.' => visitor_text('Spam verification failed or expired. Please complete a new verification.'),
        'Spam verification is temporarily unavailable. Please try again later.' => visitor_text('Spam verification is temporarily unavailable. Please try again later.'),
        'Incorrect security answer. Please answer the new question and try again.' => visitor_text('Incorrect security answer. Please answer the new question and try again.'),
        'Verification expired or was too fast. Please try again.' => visitor_text('Verification expired or was too fast. Please try again.'),
        'Verification is temporarily unavailable. Please try again later.' => visitor_text('Verification is temporarily unavailable. Please try again later.'),
        'An attachment could not be accepted. Check its type, size and the server upload limit.' => visitor_text('An attachment could not be accepted. Check its type, size and the server upload limit.'),
        'Please check the required fields and try again.' => visitor_text('Please check the required fields and try again.'),
        'Too many messages. Please wait before trying again.' => visitor_text('Too many messages. Please wait before trying again.'),
        'What is {a} + {b}?' => visitor_text('What is {a} + {b}?'),
    ];
    // Keep default English form HTML compact.
    return array_filter($messages,static function($translated,$source){return $translated!==$source;},ARRAY_FILTER_USE_BOTH);
}
function visitor_messages_attribute(): string {
    return esc_attr((string)wp_json_encode((object)visitor_messages(),JSON_UNESCAPED_UNICODE));
}
