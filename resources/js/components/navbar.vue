
<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const isScrolled = ref(false);
const mobileMenuOpen = ref(false);

const handleScroll = () => {
    isScrolled.value = window.scrollY > 20;
};

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
    handleScroll();
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});
</script>

<template>
    <header :class="['navbar', { scrolled: isScrolled }]">
        <div class="navbar-container">

            <a href="#home" class="logo" @click="closeMobileMenu">
                Talent<span>Match</span><i>.</i>
            </a>

            <nav :class="['nav-links', { 'mobile-open': mobileMenuOpen }]">
                <a href="#home" @click="closeMobileMenu">Home</a>
                <a href="#features" @click="closeMobileMenu">Features</a>
                <a href="#how-it-works" @click="closeMobileMenu">How It Works</a>
                <a href="#about" @click="closeMobileMenu">About</a>

                <div class="mobile-actions">
                    <a href="/login" class="mobile-login">Login</a>
                    <a href="#register" class="mobile-signup">Get Started →</a>
                </div>
            </nav>

            <div class="nav-actions">
                <a href="/login" class="login-btn">Login</a>
                <a href="#register" class="signup-btn">
                    Get Started <AppIcon name="arrow-up-right" :size="14" />
                </a>
            </div>

            <button
                class="menu-toggle"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen"
                aria-label="Toggle navigation"
            >
                <span :class="{ active: mobileMenuOpen }"></span>
                <span :class="{ active: mobileMenuOpen }"></span>
            </button>

        </div>
    </header>
</template>

<style scoped>
.navbar {
    position: sticky;
    top: 0;
    width: 100%;
    z-index: 100;
    background: rgba(248, 247, 242, 0.94);
    border-bottom: 1px solid transparent;
    transition: all 0.3s ease;
}

.navbar.scrolled {
    background: rgba(255, 255, 255, 0.88);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border-bottom-color: rgba(23, 43, 77, 0.08);
    box-shadow: 0 5px 25px rgba(23, 43, 77, 0.05);
}

.navbar-container {
    max-width: 1440px;
    min-height: 82px;
    padding: 0 8%;
    margin: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.logo {
    color: #172B4D;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -1.2px;
    text-decoration: none;
    white-space: nowrap;
}

.logo span {
    color: #1760B8;
}

.logo i {
    color: #1760B8;
    font-style: normal;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 34px;
}

.nav-links > a {
    position: relative;
    color: #68758A;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    transition: color 0.25s ease;
}

.nav-links > a::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: -8px;
    width: 0;
    height: 2px;
    background: #1760B8;
    border-radius: 5px;
    transition: width 0.25s ease;
}

.nav-links > a:hover {
    color: #1760B8;
}

.nav-links > a:hover::after {
    width: 100%;
}

.nav-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.login-btn,
.signup-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    border-radius: 9px;
    padding: 12px 19px;
    font-size: 13px;
    font-weight: 700;
    transition: all 0.25s ease;
}

.login-btn {
    color: #172B4D;
    border: 1px solid #DCE2EA;
    background: transparent;
}

.login-btn:hover {
    background: #EAF2FF;
    border-color: #C6D9F4;
}

.signup-btn {
    color: white;
    background: #1760B8;
    border: 1px solid #1760B8;
    gap: 10px;
    box-shadow: 0 5px 15px rgba(23, 96, 184, 0.15);
}

.signup-btn:hover {
    background: #124B91;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(23, 96, 184, 0.2);
}

.menu-toggle,
.mobile-actions {
    display: none;
}

@media (max-width: 900px) {
    .navbar-container {
        padding: 0 5%;
    }

    .nav-links {
        gap: 18px;
    }
}

@media (max-width: 700px) {
    .navbar-container {
        min-height: 72px;
    }

    .nav-actions {
        display: none;
    }

    .menu-toggle {
        width: 42px;
        height: 42px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        background: white;
        border: 1px solid #E5EAF1;
        border-radius: 10px;
        cursor: pointer;
    }

    .menu-toggle span {
        width: 18px;
        height: 2px;
        background: #172B4D;
        border-radius: 5px;
        transition: all 0.25s ease;
    }

    .menu-toggle span:first-child.active {
        transform: translateY(4px) rotate(45deg);
    }

    .menu-toggle span:last-child.active {
        transform: translateY(-4px) rotate(-45deg);
    }

    .nav-links {
        position: absolute;
        top: calc(100% + 1px);
        left: 0;
        right: 0;
        display: none;
        flex-direction: column;
        align-items: stretch;
        gap: 0;
        padding: 12px 5% 22px;
        background: white;
        border-bottom: 1px solid #E8EDF5;
        box-shadow: 0 15px 25px rgba(23, 43, 77, 0.06);
    }

    .nav-links.mobile-open {
        display: flex;
    }

    .nav-links > a {
        padding: 14px 0;
        border-bottom: 1px solid #F0F2F6;
    }

    .nav-links > a::after {
        display: none;
    }

    .mobile-actions {
        display: flex;
        gap: 10px;
        padding-top: 18px;
    }

    .mobile-actions a {
        flex: 1;
        text-align: center;
        padding: 13px;
        border-radius: 9px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
    }

    .mobile-login {
        color: #172B4D;
        border: 1px solid #DCE2EA;
    }

    .mobile-signup {
        color: white;
        background: #1760B8;
    }
}
/* HERO CARD LAYERING */
.talent-card.main-card {
    position: relative;
    z-index: 2;
}

.job-card.floating-job {
    z-index: 3;
    transform: translateY(-25px);
}

.stats-card.floating-stats {
    z-index: 3;
}

/* Keep hero content above decorative elements */
.hero-content {
    position: relative;
    z-index: 4;
}
</style>
