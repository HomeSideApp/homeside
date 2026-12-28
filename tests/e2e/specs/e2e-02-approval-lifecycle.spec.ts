import { expect, monitorPage, test } from '../fixtures/test';
import { clearMailbox, waitForBootstrapLink, waitForEmailConfirmationLink } from '../fixtures/mail';
import { registrationState, seedE2EState, setRegistrationPolicy } from '../fixtures/setup';
import { FIXTURE, user } from '../fixtures/users';
import { ApprovalPanelPage } from '../pages/ApprovalPanelPage';
import { DashboardPage } from '../pages/DashboardPage';
import { LoginPage } from '../pages/LoginPage';
import { OtpSetupPage } from '../pages/OtpSetupPage';
import { RegisterPage } from '../pages/RegisterPage';
import { ResendEnrolmentPage } from '../pages/ResendEnrolmentPage';

/**
 * E2E-02 — The flagship approval lifecycle, driven by TWO real browser
 * contexts that never share a session:
 *
 *   A. an applicant registers under `approval_required`, sees the pending
 *      state, and is refused the dashboard;
 *   B. an administrator signs in with a real password and a real TOTP code,
 *      finds the request in the approval panel and approves it;
 *   A. the applicant proves the address from the real Mailpit confirmation
 *      link (which opens no session), then — once approved — requests a fresh
 *      enrolment link (an approval-required registration is never handed one),
 *      enrols a second factor and reaches the dashboard, then logs out and
 *      signs back in with password + TOTP.
 *
 * Two rules of the shipped product shape the flow and are asserted as such:
 *
 *  - the confirmation mail is proof of ownership, NOT a signed-in session: the
 *    link authorises itself (signature plus the hash of the address), so it
 *    works with no session at all, it verifies the address, and it still opens
 *    no session; a pending account gets no way in either;
 *  - login always demands a second factor, so an approved account that has none
 *    gets back in through the token-free `auth/enrolment/resend` page.
 *
 * The approval is performed through the panel, never with a database update.
 */
const LINK_SENT_MESSAGE =
    'If your account is pending two-step activation, we have just sent you a new link.';

test.describe('E2E-02 approval lifecycle across two real browser contexts', () => {
    test.beforeEach(async () => {
        seedE2EState();
        setRegistrationPolicy('web', 'approval_required');
        await clearMailbox();
    });

    test('a pending applicant is approved from the panel, then enrols, verifies and signs in @critical', async ({
        browser,
    }, testInfo) => {
        const applicantEmail = `e2e-applicant-${Date.now()}@homeside.test`;
        const applicantName = 'E2E Applicant';
        const applicantPassword = 'applicant-correct-horse-battery';

        const contextA = await browser.newContext();
        const pageA = await contextA.newPage();
        const monitorA = monitorPage(pageA);

        const contextB = await browser.newContext();
        const pageB = await contextB.newPage();
        const monitorB = monitorPage(pageB);

        let enrolmentSecret = '';

        try {
            await test.step('browser A registers under approval_required and sees the pending state', async () => {
                const register = new RegisterPage(pageA);
                await register.goto();
                await register.expectSignupFormAvailable();
                await register.fillAndSubmit(applicantName, applicantEmail, applicantPassword);

                await expect(pageA).toHaveURL(/\/login/);
                await expect(
                    pageA.getByText('Your account was created and is pending administrator approval.'),
                ).toBeVisible();

                const pending = registrationState(applicantEmail);
                expect(pending.approval_status).toBe('pending');
                expect(pending.email_verified).toBe(false);
            });

            await test.step('the confirmation link proves the address without opening a session', async () => {
                const confirmationLink = await waitForEmailConfirmationLink(applicantEmail);

                await pageA.goto(confirmationLink);

                // The signature over the link IS the proof of ownership, so the
                // click works with no session at all: it verifies the address
                // and nothing else. A pending account can lose nothing by
                // proving its mailbox, but it still gets no enrolment path, so
                // it lands on the login page with the usual marker.
                await expect(pageA).toHaveURL(/\/login\?verified=1/);
                await expect(pageA.getByRole('button', { name: 'Log in' })).toBeVisible();

                expect(registrationState(applicantEmail).email_verified).toBe(true);

                // And the click itself authenticated nobody: `/verify-email` is
                // the signed-in notice page, so a session would render it and no
                // session bounces to the login page.
                await pageA.goto('/verify-email');
                await expect(pageA).toHaveURL(/\/login/);
            });

            await test.step('browser A is refused the dashboard while still pending', async () => {
                await pageA.goto('/dashboard');
                await expect(pageA).toHaveURL(/\/login/);
            });

            await test.step('browser B signs in with a real password and a real TOTP code', async () => {
                const login = new LoginPage(pageB);
                await login.goto();
                await login.login(FIXTURE.admin, user(FIXTURE.admin).password);
                await new DashboardPage(pageB).expectAuthenticated();
            });

            await test.step('browser B approves through the panel and the panel reflects the new state', async () => {
                const panel = new ApprovalPanelPage(pageB);
                await panel.goto();
                await panel.expectPending(applicantEmail);
                await panel.approve(applicantEmail);

                const approved = registrationState(applicantEmail);
                expect(approved.approval_status).toBe('approved');
                // The approving administrator's identity is recorded, and the
                // account is usable: approval confers the baseline `user` role.
                expect(approved.approved_by).toBe(FIXTURE.admin);
                expect(approved.roles).toContain('user');
            });

            await test.step('browser A requests a fresh enrolment link and enrols a second factor', async () => {
                // An approval-required registration is never handed an enrolment
                // path, so the approved applicant asks for one by email.
                const resend = new ResendEnrolmentPage(pageA);
                await resend.goto();
                await resend.requestLink(applicantEmail);
                await expect(pageA.getByText(LINK_SENT_MESSAGE)).toBeVisible();

                await pageA.goto(await waitForBootstrapLink(applicantEmail));

                const setup = new OtpSetupPage(pageA);
                enrolmentSecret = await setup.secret();
                expect(enrolmentSecret.length).toBeGreaterThan(10);

                // The address was proven by the confirmation link and the
                // account is approved, so confirming the second factor is what
                // finally opens the session.
                await setup.submitGeneratedCode(enrolmentSecret);

                // Enrolment succeeds by rendering the recovery codes on the
                // enrolment page (it does not redirect), so reaching the
                // dashboard is an explicit navigation that proves the session.
                await pageA.goto('/dashboard');
                await new DashboardPage(pageA).expectAuthenticated();

                const enrolled = registrationState(applicantEmail);
                expect(enrolled.two_factor_enabled).toBe(true);
                expect(enrolled.email_verified).toBe(true);
            });

            await test.step('browser A logs out and back in with password + TOTP', async () => {
                const dashboard = new DashboardPage(pageA);
                await dashboard.logout();

                const login = new LoginPage(pageA);
                await login.goto();
                await login.login(applicantEmail, applicantPassword, enrolmentSecret);
                await dashboard.expectAuthenticated();
            });

            await test.step('the two sessions never mixed', async () => {
                // Browser B is still signed in as the administrator, not as the applicant.
                await expect(pageB).not.toHaveURL(/\/login/);
                expect(registrationState(FIXTURE.admin).approval_status).toBe('approved');
            });
        } finally {
            await monitorA.flush(testInfo);
            await monitorB.flush(testInfo);
            await contextA.close();
            await contextB.close();
        }
    });
});
