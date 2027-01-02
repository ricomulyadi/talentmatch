<script setup>
import { ref } from 'vue';

const showPassword = ref(false);
const email = ref('');
const password = ref('');
const rememberMe = ref(false);
const isLoading = ref(false);
const errorMessage = ref('');

const handleLogin = async () => {
    errorMessage.value = '';
    isLoading.value = true;

    try {
        const csrfToken = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content');

        const response = await fetch('/login', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({
                email: email.value,
                password: password.value,
                remember: rememberMe.value,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            errorMessage.value = data.message || 'Email atau password salah.';
            return;
        }

        // Pindah otomatis ke halaman dashboard setelah login berhasil
        window.location.href = data.redirect || '/talent/dashboard';
    } catch (error) {
        console.error('Error login:', error);
        errorMessage.value = 'Gagal terhubung ke server. Pastikan Laravel sedang berjalan.';
    } finally {
        isLoading.value = false;
    }
};
</script>

<template>
    <main class="login-page">

        <!-- LEFT BRANDING -->
        <section class="login-brand">
            <a href="/" class="brand-logo">
                Talent<span>Match</span>.
            </a>

            <div class="brand-content">
                <span class="brand-label">YOUR POTENTIAL STARTS HERE</span>

                <h1>
                    Find your people.
                    <span>Build your future.</span>
                </h1>

                <p>
                    Connect with talented people, discover opportunities,
                    and turn your potential into something meaningful.
                </p>

                <div class="brand-visual">
                    <div class="visual-circle circle-one"></div>
                    <div class="visual-circle circle-two"></div>

                    <div class="visual-card">
                        <div class="visual-avatar">TM</div>
                        <div class="visual-info">
                            <strong>Better Together</strong>
                            <span>Discover your next connection</span>
                        </div>
                        <div class="visual-star">✦</div>
                    </div>

                    <div class="visual-floating">
                        <span>✦</span>
                        Find your match
                    </div>
                </div>
            </div>

            <span class="brand-footer">
                © 2026 Talent Match. Made for people with potential.
            </span>
        </section>

        <!-- RIGHT LOGIN FORM -->
        <section class="login-form-section">

            <div class="login-form-wrapper">

                <div class="mobile-logo">
                    <a href="/" class="brand-logo">
                        Talent<span>Match</span>.
                    </a>
                </div>

                <div class="form-heading">
                    <span class="welcome-label">WELCOME BACK</span>
                    <h2>Sign in to your account</h2>
                    <p>
                        Welcome back! Please enter your details.
                    </p>
                </div>

                <form @submit.prevent="handleLogin">

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            id="email"
                            v-model="email"
                            type="email"
                            placeholder="you@example.com"
                            autocomplete="email"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <div class="password-label">
                            <label for="password">Password</label>
                            <a href="#">Forgot password?</a>
                        </div>

                        <div class="password-input">
                            <input
                                id="password"
                                v-model="password"
                                :type="showPassword ? 'text' : 'password'"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            />

                            <button
                                type="button"
                                class="toggle-password"
                                @click="showPassword = !showPassword"
                            >
                                {{ showPassword ? 'Hide' : 'Show' }}
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="remember-option">
                            <input
                                v-model="rememberMe"
                                type="checkbox"
                            />
                            <span>Remember me</span>
                        </label>
                    </div>

                    <p
                        v-if="errorMessage"
                        style="color: #DC2626; font-size: 12px; font-weight: 600; margin: 0 0 14px;"
                    >
                        {{ errorMessage }}
                    </p>

                    <button type="submit" class="login-submit" :disabled="isLoading">
                        {{ isLoading ? 'Signing In...' : 'Sign In' }} <span>↗</span>
                    </button>

                </form>

                <div class="form-divider">
                    <span>OR</span>
                </div>

                <button type="button" class="google-button">
                    <span class="google-icon">G</span>
                    Continue with Google
                </button>

                <p class="signup-prompt">
                    Don't have an account?
                    <a href="/register">Create an account</a>
                </p>

                <a href="/" class="back-home">
                    ← Back to homepage
                </a>

            </div>

        </section>

    </main>
</template>

<style scoped>
.login-page {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #FFFFFF;
    font-family: Arial, sans-serif;
}

.login-page *,
.login-page *::before,
.login-page *::after {
    font-family: Arial, sans-serif;
    box-sizing: border-box;
}

.login-page input,
.login-page button {
    font-family: Arial, sans-serif;
}

/* BRANDING */
.login-brand {
    position: relative;
    min-height: 100vh;
    padding: 45px 9%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
    background: #F8F7F2;
}

.brand-logo {
    color: #172B4D;
    font-size: 25px;
    font-weight: 900;
    letter-spacing: -1.2px;
    text-decoration: none;
}

.brand-logo span {
    color: #1760B8;
}

.brand-content {
    max-width: 510px;
    margin: auto 0;
    padding: 65px 0;
}

.brand-label,
.welcome-label {
    color: #1760B8;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.7px;
}

.brand-content h1 {
    color: #172B4D;
    font-size: clamp(38px, 4.5vw, 58px);
    line-height: 1.12;
    letter-spacing: -2.5px;
    margin: 22px 0;
}

.brand-content h1 span {
    color: #1760B8;
}

.brand-content > p {
    color: #718096;
    font-size: 15px;
    line-height: 1.9;
    max-width: 420px;
}

/* BRAND VISUAL */
.brand-visual {
    position: relative;
    height: 190px;
    margin-top: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.visual-circle {
    position: absolute;
    border-radius: 50%;
    border: 1px solid rgba(23, 96, 184, 0.12);
}

.circle-one {
    width: 190px;
    height: 190px;
}

.circle-two {
    width: 145px;
    height: 145px;
    background: rgba(234, 242, 255, 0.7);
}

.visual-card {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 19px;
    width: min(340px, 90%);
    background: #FFFFFF;
    border: 1px solid #E9EDF3;
    border-radius: 17px;
    box-shadow: 0 18px 45px rgba(23, 43, 77, 0.08);
}

.visual-avatar {
    width: 45px;
    height: 45px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: #1760B8;
    color: white;
    font-weight: 900;
}

.visual-info strong,
.visual-info span {
    display: block;
}

.visual-info strong {
    color: #172B4D;
    font-size: 13px;
}

.visual-info span {
    color: #8793A5;
    font-size: 10px;
    margin-top: 5px;
}

.visual-star {
    margin-left: auto;
    color: #1760B8;
    font-size: 21px;
}

.visual-floating {
    position: absolute;
    z-index: 3;
    right: 4%;
    bottom: 0;
    padding: 11px 15px;
    background: #FFFFFF;
    border-radius: 10px;
    color: #1760B8;
    font-size: 11px;
    font-weight: 700;
    box-shadow: 0 8px 25px rgba(23, 43, 77, 0.08);
}

.visual-floating span {
    margin-right: 5px;
}

.brand-footer {
    color: #9AA4B3;
    font-size: 11px;
}

/* LOGIN FORM */
.login-form-section {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 60px 9%;
}

.login-form-wrapper {
    width: 100%;
    max-width: 420px;
}

.mobile-logo {
    display: none;
}

.form-heading {
    margin-bottom: 38px;
}

.form-heading h2 {
    color: #172B4D;
    font-size: 30px;
    letter-spacing: -1px;
    margin: 14px 0 10px;
}

.form-heading p {
    color: #8793A5;
    font-size: 13px;
    margin: 0;
}

.form-group {
    margin-bottom: 23px;
}

.form-group label {
    display: block;
    color: #172B4D;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 10px;
}

.form-group input {
    width: 100%;
    height: 51px;
    padding: 0 15px;
    color: #172B4D;
    background: #FFFFFF;
    border: 1px solid #DCE2EA;
    border-radius: 9px;
    outline: none;
    font-size: 13px;
    transition: border 0.2s, box-shadow 0.2s;
}

.form-group input:focus {
    border-color: #1760B8;
    box-shadow: 0 0 0 3px rgba(23, 96, 184, 0.09);
}

.form-group input::placeholder {
    color: #B0B8C4;
}

.password-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.password-label a {
    color: #1760B8;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
}

.password-input {
    position: relative;
}

.password-input input {
    padding-right: 65px;
}

.toggle-password {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    border: 0;
    background: transparent;
    color: #1760B8;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.form-options {
    margin: 2px 0 25px;
}

.remember-option {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #718096;
    font-size: 12px;
    cursor: pointer;
}

.remember-option input {
    accent-color: #1760B8;
    width: 15px;
    height: 15px;
}

.login-submit {
    width: 100%;
    height: 51px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: #FFFFFF;
    background: #1760B8;
    border: 0;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s ease;
}

.login-submit:hover {
    background: #124B91;
    transform: translateY(-2px);
}

.form-divider {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 28px 0;
    color: #A0AABB;
    font-size: 10px;
    font-weight: 700;
}

.form-divider::before,
.form-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: #E9EDF3;
}

.google-button {
    width: 100%;
    height: 49px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: #172B4D;
    background: #FFFFFF;
    border: 1px solid #DCE2EA;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}

.google-icon {
    font-size: 17px;
    font-weight: 900;
    color: #4285F4;
}

.signup-prompt {
    color: #8793A5;
    font-size: 12px;
    text-align: center;
    margin: 30px 0 22px;
}

.signup-prompt a {
    color: #1760B8;
    font-weight: 700;
    text-decoration: none;
}

.back-home {
    display: block;
    color: #8793A5;
    text-align: center;
    font-size: 11px;
    text-decoration: none;
}

/* RESPONSIVE */
@media (max-width: 850px) {
    .login-page {
        grid-template-columns: 0.85fr 1.15fr;
    }

    .login-brand {
        padding: 35px 7%;
    }

    .login-form-section {
        padding: 45px 7%;
    }
}

@media (max-width: 650px) {
    .login-page {
        display: block;
    }

    .login-brand {
        display: none;
    }

    .login-form-section {
        min-height: 100vh;
        padding: 35px 7%;
    }

    .login-form-wrapper {
        max-width: 430px;
    }

    .mobile-logo {
        display: block;
        margin-bottom: 65px;
    }

    .form-heading h2 {
        font-size: 27px;
    }
}
/* PAGE ENTRANCE ANIMATION */
.login-brand {
    animation: fadeInLeft 0.8s ease both;
}

.login-form-section {
    animation: fadeInRight 0.8s ease both;
}

.brand-content {
    animation: fadeInUp 0.9s ease 0.2s both;
}

.form-heading {
    animation: fadeInUp 0.7s ease 0.2s both;
}

.form-group {
    animation: fadeInUp 0.7s ease 0.3s both;
}

.login-submit {
    animation: fadeInUp 0.7s ease 0.4s both;
}

@keyframes fadeInLeft {
    from {
        opacity: 0;
        transform: translateX(-25px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes fadeInRight {
    from {
        opacity: 0;
        transform: translateX(25px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(18px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
/* FLOATING VISUAL */
.visual-card {
    animation: floating 4s ease-in-out infinite;
}

.visual-floating {
    animation: floatingBadge 3.5s ease-in-out infinite;
}

.circle-one {
    animation: rotateCircle 20s linear infinite;
}

@keyframes floating {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-9px);
    }
}

@keyframes floatingBadge {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-6px);
    }
}

@keyframes rotateCircle {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
/* BUTTON INTERACTION */
.login-submit,
.google-button,
.toggle-password {
    transition: all 0.25s ease;
}

.login-submit:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 22px rgba(23, 96, 184, 0.2);
}

.google-button:hover {
    border-color: #1760B8;
    background: #F8FAFF;
    transform: translateY(-2px);
}

.toggle-password:hover {
    color: #124B91;
}
@media (prefers-reduced-motion: reduce) {
    .login-page *,
    .login-page *::before,
    .login-page *::after {
        animation: none !important;
        transition: none !important;
        scroll-behavior: auto !important;
    }
}
</style>
