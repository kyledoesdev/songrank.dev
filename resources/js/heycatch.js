import { analytics } from '@heycatch/sdk';

const IDENTIFIED_KEY = 'heycatch-identified';

const projectKey = document.querySelector('meta[name="heycatch-project-key"]')?.content;

if (projectKey) {
    analytics.init({
        projectKey,
        requestBatching: false,
        install: {
            framework: 'web',
            agent: 'claude-code',
        },
    });

    const identity = document.querySelector('meta[name="heycatch-identity"]');

    if (identity) {
        analytics.setIdentity(
            identity.content,
            { name: identity.dataset.name, plan: identity.dataset.plan },
            { signup_date: identity.dataset.signupDate },
        );

        localStorage.setItem(IDENTIFIED_KEY, '1');
    } else if (localStorage.getItem(IDENTIFIED_KEY)) {
        analytics.resetIdentity();

        localStorage.removeItem(IDENTIFIED_KEY);
    }
}
