<script setup>
import { computed, ref } from 'vue';

const fullName = ref('');
const email = ref('');
const username = ref('');
const accountType = ref('talent'); // Pilihan: 'talent' atau 'company'
const companyName = ref('');
const industry = ref('');
const companyLocation = ref('');
const companyWebsite = ref('');
const companyDescription = ref('');

const password = ref('');
const confirmPassword = ref('');
const showPassword = ref(false);
const showConfirmPassword = ref(false);
const agreeTerms = ref(false);
const isLoading = ref(false);
const errorMessage = ref('');

const passwordMatch = computed(() => {
    return confirmPassword.value === '' || password.value === confirmPassword.value;
});

const handleRegister = async () => {
    errorMessage.value = '';

    if (password.value !== confirmPassword.value) {
        errorMessage.value = 'Passwords do not match.';
        return;
    }

    isLoading.value = true;

    try {
        const csrfToken = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content');

        const response = await fetch('/register', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({
                _token: csrfToken,
                name: fullName.value,
                email: email.value,
                username: username.value,
                password: password.value,
                password_confirmation: confirmPassword.value,
                role: accountType.value,
                company_name: accountType.value === 'company' ? companyName.value : null,
                industry: accountType.value === 'company' ? industry.value : null,
                location: accountType.value === 'company' ? companyLocation.value : null,
                website: accountType.value === 'company' ? companyWebsite.value : null,
                description: accountType.value === 'company' ? companyDescription.value : null
            })
        });

        const data = await response.json();

        if (!response.ok) {
            if (data.errors) {
                errorMessage.value = Object.values(data.errors)[0][0];
            } else {
                errorMessage.value = data.message || 'Pendaftaran gagal.';
            }
            return;
        }

        window.location.href = data.redirect || '/talent/dashboard';
    } catch (error) {
        console.error('Error register:', error);
        errorMessage.value = 'Gagal terhubung ke server.';
    } finally {
        isLoading.value = false;
    }
};
</script>

<template>
    <main class="register-page">
        <section class="register-brand">
            <a href="/" class="register-logo">Talent<span>Match</span>.</a>

            <div class="register-brand-content">
                <span class="register-label">START YOUR JOURNEY</span>
                <h1>Your next opportunity <span>starts with a connection.</span></h1>
                <p>
                    Create your account, showcase your potential,
                    and discover people and opportunities that move you forward.
                </p>

                <div class="register-visual">
                    <div class="orbit-scene">
                        <div class="orbit orbit-one"><span class="orbit-dot"></span></div>
                        <div class="orbit orbit-two"><span class="orbit-dot"></span></div>
                        <div class="orbit orbit-three"></div>
                        <div class="morph-shape"></div>
                        <div class="center-circle"><span>TM</span></div>

                        <div class="floating-diamond diamond-one"></div>
                        <div class="floating-diamond diamond-two"></div>
                        <div class="floating-diamond diamond-three"></div>

                        <div class="particle particle-one"></div>
                        <div class="particle particle-two"></div>
                        <div class="particle particle-three"></div>
                        <div class="particle particle-four"></div>
                        <div class="particle particle-five"></div>
                        <div class="particle particle-six"></div>
                    </div>

                    <div class="register-profile-card">
                        <div class="profile-avatar">TM</div>
                        <div class="profile-details">
                            <strong>Your journey begins here</strong>
                            <span>Meet your next connection</span>
                        </div>
                        <div class="profile-star">✦</div>
                    </div>

                    <div class="register-floating">
                        <span>✦</span> Find your potential
                    </div>
                </div>
            </div>

            <span class="register-brand-footer">
                © 2026 Talent Match. Made for people with potential.
            </span>
        </section>

        <section class="register-form-section">
            <div class="register-form-wrapper">
                <div class="register-mobile-logo">
                    <a href="/" class="register-logo">Talent<span>Match</span>.</a>
                </div>

                <div class="register-heading">
                    <span class="register-welcome">JOIN TALENT MATCH</span>
                    <h2>Create your account</h2>
                    <p>Start discovering your potential today.</p>
                </div>

                <form @submit.prevent="handleRegister">
                    <div class="register-group">
                        <label for="fullName">Full Name</label>
                        <input id="fullName" v-model.trim="fullName" type="text"
                            placeholder="Enter your full name" autocomplete="name" required />
                    </div>

                    <div class="register-group">
                        <label for="registerEmail">Email Address</label>
                        <input id="registerEmail" v-model.trim="email" type="email"
                            placeholder="you@example.com" autocomplete="email" required />
                    </div>

                    <div class="register-group">
                        <label for="username">Username</label>
                        <input id="username" v-model.trim="username" type="text"
                            placeholder="Choose your username" autocomplete="username"
                            minlength="3" required />
                    </div>

                    <div class="register-group">
                        <label>Account Type</label>
                        <div class="account-type-grid">
                            <button type="button"
                                :class="['account-type', { selected: accountType === 'talent' }]"
                                @click="accountType = 'talent'">
                                <span class="account-icon">✦</span>
                                <span class="account-info">
                                    <strong>Talent</strong>
                                    <small>Showcase your skills</small>
                                </span>
                                <span v-if="accountType === 'talent'" class="account-check">✓</span>
                            </button>
                            <button type="button"
                                :class="['account-type', { selected: accountType === 'company' }]"
                                @click="accountType = 'company'">
                                <span class="account-icon">↗</span>
                                <span class="account-info">
                                    <strong>Company</strong>
                                    <small>Find talented people</small>
                                </span>
                                <span v-if="accountType === 'company'" class="account-check">✓</span>
                            </button>
                        </div>
                    </div>

                    <template v-if="accountType === 'company'">
                        <div class="company-form-heading">
                            <span class="company-form-icon">✦</span>
                            <div>
                                <strong>Company Information</strong>
                                <small>Complete your company profile to get started.</small>
                            </div>
                        </div>

                        <div class="register-group">
                            <label for="companyName">Company Name <span class="required">*</span></label>
                            <input id="companyName" v-model.trim="companyName" type="text"
                                placeholder="e.g. PT. Budiman Tech" maxlength="255" required />
                        </div>

                        <div class="register-group">
                            <label for="industry">Industry</label>
                            <select id="industry" v-model="industry">
                                <option value="">Select industry</option>
                                <option>Information Technology</option>
                                <option>Software Development</option>
                                <option>Creative Agency</option>
                                <option>Digital Marketing</option>
                                <option>Education</option>
                                <option>Finance</option>
                                <option>Healthcare</option>
                                <option>Manufacturing</option>
                                <option>Retail</option>
                                <option>Other</option>
                            </select>
                        </div>

                        <div class="register-group">
                            <label for="companyLocation">Company Location</label>
                            <input id="companyLocation" v-model.trim="companyLocation" type="text"
                                placeholder="e.g. Palembang, Indonesia" maxlength="255" />
                        </div>

                        <div class="register-group">
                            <label for="companyWebsite">Company Website</label>
                            <input id="companyWebsite" v-model.trim="companyWebsite" type="url"
                                placeholder="https://example.com" maxlength="255" />
                        </div>

                        <div class="register-group">
                            <label for="companyDescription">Company Description</label>
                            <textarea id="companyDescription" v-model.trim="companyDescription"
                                rows="3" placeholder="Tell us briefly about your company..."></textarea>
                        </div>
                    </template>

                    <div class="register-group">
                        <label for="registerPassword">Password</label>
                        <div class="register-password">
                            <input id="registerPassword" v-model="password"
                                :type="showPassword ? 'text' : 'password'"
                                placeholder="Create a password" autocomplete="new-password"
                                minlength="8" required />
                            <button type="button" class="password-toggle"
                                @click="showPassword = !showPassword">
                                {{ showPassword ? 'Hide' : 'Show' }}
                            </button>
                        </div>
                        <small class="register-hint">Use at least 8 characters.</small>
                    </div>

                    <div class="register-group">
                        <label for="confirmPassword">Confirm Password</label>
                        <div class="register-password">
                            <input id="confirmPassword" v-model="confirmPassword"
                                :type="showConfirmPassword ? 'text' : 'password'"
                                placeholder="Re-enter your password"
                                autocomplete="new-password" required />
                            <button type="button" class="password-toggle"
                                @click="showConfirmPassword = !showConfirmPassword">
                                {{ showConfirmPassword ? 'Hide' : 'Show' }}
                            </button>
                        </div>
                        <small v-if="!passwordMatch" class="password-error">
                            Passwords do not match.
                        </small>
                    </div>

                    <label class="register-terms">
                        <input v-model="agreeTerms" type="checkbox" required />
                        <span>
                            I agree to the <a href="#terms">Terms &amp; Conditions</a>
                            and <a href="#privacy">Privacy Policy</a>.
                        </span>
                    </label>

                    <small v-if="errorMessage" class="password-error" style="margin-bottom: 12px; font-weight: 700;">
                        {{ errorMessage }}
                    </small>

                    <button type="submit" class="register-submit"
                        :disabled="isLoading || !passwordMatch">
                        {{ isLoading ? 'Creating Account...' : 'Create Account' }}
                        <span v-if="!isLoading">↗</span>
                    </button>
                </form>

                <div class="register-divider"><span>OR</span></div>

                <button type="button" class="register-google-button">
                    <span class="google-icon">G</span>
                    Continue with Google
                </button>

                <p class="register-login-prompt">
                    Already have an account? <a href="/login">Sign in</a>
                </p>
                <a href="/" class="register-back-home">← Back to homepage</a>
            </div>
        </section>
    </main>
</template>

<style scoped>
*,
*::before,
*::after {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

.register-page {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #fff;
    color: #172b4d;
}

/* LEFT BRAND PANEL */
.register-brand {
    position: relative;
    min-height: 100vh;
    padding: 40px 9%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
    background: #f8f7f2;
    animation: panelEnterLeft .9s cubic-bezier(.2,.75,.25,1) both;
}

.register-logo {
    color: #172b4d;
    font-size: 25px;
    font-weight: 900;
    letter-spacing: -1.2px;
    text-decoration: none;
}
.register-logo span { color: #1760b8; }

.register-brand-content {
    max-width: 510px;
    margin: auto 0;
    padding: 35px 0 10px;
    animation: contentEnter 1s .15s both;
}

.register-label,
.register-welcome {
    color: #1760b8;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.7px;
}

.register-brand-content h1 {
    color: #172b4d;
    font-size: clamp(36px, 4vw, 54px);
    line-height: 1.12;
    letter-spacing: -2.3px;
    margin: 20px 0;
}
.register-brand-content h1 span {
    display: block;
    color: #1760b8;
}
.register-brand-content > p {
    color: #718096;
    font-size: 14px;
    line-height: 1.9;
    max-width: 420px;
}
.register-brand-footer {
    color: #9aa4b3;
    font-size: 11px;
}

/* ORBIT ANIMATION */
.register-visual {
    position: relative;
    height: 310px;
    margin-top: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    isolation: isolate;
}

.orbit-scene {
    position: absolute;
    width: 300px;
    height: 300px;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 0;
}

.orbit {
    position: absolute;
    border: 1.5px solid rgba(23,96,184,.28);
    border-radius: 50%;
}
.orbit-one {
    width: 145px;
    height: 145px;
    animation: orbitSpin 12s linear infinite;
}
.orbit-two {
    width: 220px;
    height: 220px;
    border-style: dashed;
    border-color: rgba(23,96,184,.3);
    animation: orbitSpinReverse 20s linear infinite;
}
.orbit-three {
    width: 290px;
    height: 290px;
    border-color: rgba(23,96,184,.15);
    animation: orbitBreathe 6s ease-in-out infinite;
}
.orbit-dot {
    position: absolute;
    top: 50%;
    left: -5px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #1760b8;
    box-shadow: 0 0 12px rgba(23,96,184,.45);
}

.morph-shape {
    position: absolute;
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg,#1760b8,#7eaeec 58%,#c8deff);
    border-radius: 42% 58% 65% 35% / 45% 40% 60% 55%;
    box-shadow: 0 15px 40px rgba(23,96,184,.2);
    animation: shapeMorph 10s ease-in-out infinite;
}

.center-circle {
    position: absolute;
    z-index: 2;
    width: 62px;
    height: 62px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.96);
    border: 1px solid #e4edfa;
    border-radius: 20px;
    box-shadow: 0 12px 30px rgba(23,43,77,.16);
    animation: logoLevitate 5s ease-in-out infinite;
}
.center-circle span {
    color: #1760b8;
    font-size: 21px;
    font-weight: 900;
    letter-spacing: -1.5px;
}

.floating-diamond {
    position: absolute;
    width: 17px;
    height: 17px;
    background: linear-gradient(135deg,#1760b8,#a9ccfa);
    border-radius: 4px;
    transform: rotate(45deg);
    box-shadow: 0 5px 15px rgba(23,96,184,.18);
}
.diamond-one {
    top: 45px;
    right: 65px;
    animation: diamondOne 7s ease-in-out infinite;
}
.diamond-two {
    bottom: 45px;
    left: 60px;
    width: 13px;
    height: 13px;
    animation: diamondTwo 9s ease-in-out infinite;
}
.diamond-three {
    top: 50%;
    right: 12px;
    width: 10px;
    height: 10px;
    animation: diamondThree 6s ease-in-out infinite;
}

.particle {
    position: absolute;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #1760b8;
    box-shadow: 0 0 10px rgba(23,96,184,.3);
}
.particle-one { top:45px; left:75px; animation: particleOne 8s ease-in-out infinite; }
.particle-two { top:110px; right:40px; animation: particleTwo 10s ease-in-out infinite; }
.particle-three { bottom:35px; right:100px; animation: particleThree 9s ease-in-out infinite; }
.particle-four { bottom:95px; left:25px; animation: particleFour 7s ease-in-out infinite; }
.particle-five { top:20px; right:145px; width:4px; height:4px; animation: particleFive 11s ease-in-out infinite; }
.particle-six { bottom:20px; left:145px; width:5px; height:5px; animation: particleSix 12s ease-in-out infinite; }

/* PROFILE CARD */
.register-profile-card {
    position: relative;
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 13px;
    width: min(340px,90%);
    padding: 17px;
    background: #fff;
    border: 1px solid #e9edf3;
    border-radius: 17px;
    box-shadow: 0 18px 45px rgba(23,43,77,.1);
    animation: cardFloat 5s ease-in-out infinite;
}
.profile-avatar {
    width: 45px;
    height: 45px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    color: #fff;
    background: #1760b8;
    border-radius: 13px;
    font-weight: 900;
}
.profile-details strong,
.profile-details span { display: block; }
.profile-details strong { color: #172b4d; font-size: 12px; }
.profile-details span { color: #8793a5; font-size: 10px; margin-top: 5px; }
.profile-star { margin-left: auto; color: #1760b8; font-size: 21px; }

.register-floating {
    position: absolute;
    z-index: 4;
    right: 3%;
    bottom: 4px;
    padding: 11px 15px;
    color: #1760b8;
    background: #fff;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 700;
    box-shadow: 0 8px 25px rgba(23,43,77,.08);
    animation: floatingTag 4.5s ease-in-out infinite;
}
.register-floating span { margin-right: 5px; }

/* RIGHT FORM */
.register-form-section {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 45px 9%;
    animation: panelEnterRight .9s cubic-bezier(.2,.75,.25,1) both;
}
.register-form-wrapper { width: 100%; max-width: 440px; }
.register-mobile-logo { display: none; }
.register-heading { margin-bottom: 28px; }
.register-heading h2 {
    color: #172b4d;
    font-size: 29px;
    letter-spacing: -1px;
    margin: 12px 0 8px;
}
.register-heading p { color: #8793a5; font-size: 13px; margin: 0; }

/* INPUTS */
.register-group { margin-bottom: 17px; }
.register-group > label {
    display: block;
    color: #172b4d;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 9px;
}
.register-group > input,
.register-group input {
    width: 100%;
    height: 46px;
    padding: 0 14px;
    color: #172b4d;
    background: #fff;
    border: 1px solid #dce2ea;
    border-radius: 9px;
    outline: none;
    font-size: 12px;
    transition: border .25s,box-shadow .25s;
}
.register-group input:focus {
    border-color: #1760b8;
    box-shadow: 0 0 0 4px rgba(23,96,184,.08);
}
.register-group input::placeholder { color: #b0b8c4; }
.register-password { position: relative; }
.register-password input { padding-right: 65px; }
.password-toggle {
    position: absolute;
    top: 50%;
    right: 13px;
    transform: translateY(-50%);
    border: 0;
    background: transparent;
    color: #1760b8;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}
.register-hint {
    display: block;
    color: #a0aabb;
    font-size: 10px;
    margin-top: 7px;
}
.password-error {
    display: block;
    color: #d64c4c;
    font-size: 10px;
    margin-top: 7px;
}

.company-form-heading {
    display: flex;
    align-items: center;
    gap: 11px;
    margin: 22px 0 17px;
    padding: 13px;
    background: #f1f6ff;
    border: 1px solid #e0ebfb;
    border-radius: 11px;
}
.company-form-icon {
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: #1760b8;
    background: #e0ebfb;
    border-radius: 9px;
}
.company-form-heading strong,
.company-form-heading small {
    display: block;
}
.company-form-heading strong {
    color: #172b4d;
    font-size: 12px;
}
.company-form-heading small {
    margin-top: 4px;
    color: #8793a5;
    font-size: 10px;
}
.register-group select,
.register-group textarea {
    width: 100%;
    padding: 12px 14px;
    color: #172b4d;
    background: #fff;
    border: 1px solid #dce2ea;
    border-radius: 9px;
    outline: none;
    font-size: 12px;
    transition: border .25s, box-shadow .25s;
}
.register-group select {
    height: 46px;
}
.register-group textarea {
    min-height: 85px;
    resize: vertical;
    line-height: 1.6;
}
.register-group select:focus,
.register-group textarea:focus {
    border-color: #1760b8;
    box-shadow: 0 0 0 4px rgba(23,96,184,.08);
}
.register-group textarea::placeholder {
    color: #b0b8c4;
}
.required {
    color: #d64c4c;
}

/* ACCOUNT TYPE */
.account-type-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.account-type {
    position: relative;
    min-width: 0;
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 12px 10px;
    background: #fff;
    border: 1px solid #dce2ea;
    border-radius: 10px;
    text-align: left;
    cursor: pointer;
    transition: all .25s ease;
}
.account-type:hover { border-color: #a8c7ef; background: #f8faff; }
.account-type.selected {
    background: #f1f6ff;
    border-color: #1760b8;
    box-shadow: 0 0 0 2px rgba(23,96,184,.07);
}
.account-icon {
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    display: grid;
    place-items: center;
    color: #1760b8;
    background: #eaf2ff;
    border-radius: 9px;
    font-size: 17px;
}
.account-info { min-width: 0; }
.account-info strong,
.account-info small { display: block; }
.account-info strong { color: #172b4d; font-size: 11px; }
.account-info small { color: #8793a5; font-size: 9px; margin-top: 4px; }
.account-check {
    position: absolute;
    top: 7px;
    right: 8px;
    color: #1760b8;
    font-size: 10px;
    font-weight: 800;
}

/* TERMS & BUTTONS */
.register-terms {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    margin: 5px 0 21px;
    color: #718096;
    font-size: 11px;
    line-height: 1.7;
    cursor: pointer;
}
.register-terms input {
    flex-shrink: 0;
    width: 15px;
    height: 15px;
    margin-top: 2px;
    accent-color: #1760b8;
}
.register-terms a,
.register-login-prompt a {
    color: #1760b8;
    font-weight: 700;
    text-decoration: none;
}
.register-submit {
    width: 100%;
    height: 49px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: #fff;
    background: #1760b8;
    border: 0;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all .25s ease;
}
.register-submit:hover:not(:disabled) {
    background: #124b91;
    transform: translateY(-2px);
    box-shadow: 0 9px 20px rgba(23,96,184,.17);
}
.register-submit:disabled { opacity: .6; cursor: not-allowed; }
.register-divider {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 22px 0;
    color: #a0aabb;
    font-size: 10px;
    font-weight: 700;
}
.register-divider::before,
.register-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: #e9edf3;
}
.register-google-button {
    width: 100%;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: #172b4d;
    background: #fff;
    border: 1px solid #dce2ea;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all .25s ease;
}
.register-google-button:hover { border-color: #1760b8; background: #f8faff; }
.google-icon { color: #4285f4; font-size: 17px; font-weight: 900; }
.register-login-prompt {
    color: #8793a5;
    font-size: 12px;
    text-align: center;
    margin: 24px 0 18px;
}
.register-back-home {
    display: block;
    color: #8793a5;
    text-align: center;
    font-size: 11px;
    text-decoration: none;
}

/* ANIMATION KEYFRAMES */
@keyframes orbitSpin { to { transform: rotate(360deg); } }
@keyframes orbitSpinReverse { from { transform: rotate(360deg); } to { transform: rotate(0); } }
@keyframes orbitBreathe {
    0%,100% { transform: scale(.94); opacity: .45; }
    50% { transform: scale(1.04); opacity: 1; }
}
@keyframes shapeMorph {
    0%,100% {
        border-radius: 42% 58% 65% 35% / 45% 40% 60% 55%;
        transform: rotate(0) scale(1);
    }
    25% {
        border-radius: 60% 40% 35% 65% / 55% 65% 35% 45%;
        transform: rotate(90deg) scale(1.1);
    }
    50% {
        border-radius: 35% 65% 55% 45% / 40% 50% 50% 60%;
        transform: rotate(180deg) scale(.95);
    }
    75% {
        border-radius: 55% 45% 60% 40% / 65% 35% 45% 55%;
        transform: rotate(270deg) scale(1.1);
    }
}
@keyframes logoLevitate {
    0%,100% { transform: translateY(0) rotate(-5deg); }
    50% { transform: translateY(-12px) rotate(5deg); }
}
@keyframes diamondOne {
    0%,100% { transform: translate(0,0) rotate(45deg); }
    50% { transform: translate(15px,-20px) rotate(135deg); }
}
@keyframes diamondTwo {
    0%,100% { transform: translate(0,0) rotate(45deg); }
    50% { transform: translate(-15px,18px) rotate(135deg); }
}
@keyframes diamondThree {
    0%,100% { transform: translateY(0) rotate(45deg); }
    50% { transform: translateY(-20px) rotate(135deg); }
}
@keyframes particleOne { 0%,100% { transform:translate(0,0); } 50% { transform:translate(15px,-20px); } }
@keyframes particleTwo { 0%,100% { transform:translate(0,0); } 50% { transform:translate(-15px,20px); } }
@keyframes particleThree { 0%,100% { transform:translate(0,0); } 50% { transform:translate(15px,15px); } }
@keyframes particleFour { 0%,100% { transform:translate(0,0); } 50% { transform:translate(-10px,-20px); } }
@keyframes particleFive { 0%,100% { transform:translate(0,0); } 50% { transform:translate(15px,10px); } }
@keyframes particleSix { 0%,100% { transform:translate(0,0); } 50% { transform:translate(-12px,-15px); } }
@keyframes cardFloat { 0%,100% { transform:translateY(0); } 50% { transform:translateY(-7px); } }
@keyframes floatingTag { 0%,100% { transform:translateY(0) rotate(0); } 50% { transform:translateY(-9px) rotate(2deg); } }
@keyframes panelEnterLeft { from { opacity:0; transform:translateX(-24px); } to { opacity:1; transform:translateX(0); } }
@keyframes panelEnterRight { from { opacity:0; transform:translateX(24px); } to { opacity:1; transform:translateX(0); } }
@keyframes contentEnter { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }

/* RESPONSIVE */
@media (max-width: 1100px) {
    .register-brand { padding: 35px 7%; }
    .register-form-section { padding: 35px 6%; }
    .register-brand-content h1 { font-size: 40px; }
    .register-visual { height: 270px; }
    .orbit-scene { transform: translate(-50%,-50%) scale(.88); }
}
@media (max-width: 800px) {
    .register-page { grid-template-columns: .85fr 1.15fr; }
    .register-brand-content h1 { font-size: 34px; }
    .register-brand-content > p { font-size: 12px; }
    .register-profile-card { width: min(300px,94%); }
    .register-floating { right: 0; }
}
@media (max-width: 650px) {
    .register-page { display: block; }
    .register-brand { display: none; }
    .register-form-section { min-height: 100vh; padding: 30px 6%; }
    .register-form-wrapper { max-width: 450px; }
    .register-mobile-logo { display: block; margin-bottom: 38px; }
    .register-heading h2 { font-size: 27px; }
}
@media (max-width: 380px) {
    .account-type-grid { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: reduce) {
    .register-page *,
    .register-page *::before,
    .register-page *::after {
        animation: none !important;
        transition: none !important;
    }
}
</style>