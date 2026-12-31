import analytics from 'posthog-js';

const meta = (name) => document.querySelector(`meta[name="analytics-${name}"]`);

const key = meta('key')?.content;

if (key) {
    analytics.init(key, {
        api_host: meta('host').content,
        defaults: '2026-08-30',
        request_batching: false,
        disable_session_recording: true,
        disable_surveys: true,
        disable_external_dependency_loading: true,
        advanced_disable_feature_flags: true,
    });

    const identity = meta('identity');

    if (identity) {
        const { name, plan, signupDate } = identity.dataset;

        analytics.identify(identity.content, { name, plan }, { signup_date: signupDate });
    } else if (analytics.get_property('$user_state') === 'identified') {
        analytics.reset();
    }
}
