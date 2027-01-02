
<script setup>
import Navbar from './components/Navbar.vue';
</script>

<template>
    <Navbar />

    <main id="home">
        <div class="hero-content">
            <span class="eyebrow">
                <AppIcon name="sparkles" :size="14" /> Discover Your Potential
            </span>

            <h1 class="hero-title">
                Find Your People.
                <br />
                <span>Match Your Potential.</span>
            </h1>

            <p class="hero-description">
                Connect with talented people, discover opportunities,
                and build your future together.
            </p>

            <div class="hero-actions">
                <a href="/login" class="primary-btn">
                    Explore Talent <span>→</span>
                </a>

                <button class="secondary-btn">
                    Learn More
                </button>
            </div>

            <div class="hero-note">
                <span class="online-dot"></span>
                Your next opportunity starts here.
            </div>
        </div>

        
        <div class="hero-decoration">

            <!-- Main Talent Card -->
            <div class="talent-card main-card">
                <div class="card-top">
                    <span class="match-label"><AppIcon name="sparkles" :size="12" /> SMART MATCH</span>
                    <span class="match-percent">92% Match</span>
                </div>

                <div class="profile-info">
                    <div class="avatar">AR</div>
                    <div>
                        <h3>Aditya Ramadhan</h3>
                        <p>UI/UX Designer</p>
                    </div>
                </div>

                <div class="divider"></div>

                <div class="skill-tags">
                    <span>UI Design</span>
                    <span>Figma</span>
                    <span>Prototyping</span>
                </div>

                <div class="success-section">
                    <div class="success-heading">
                        <span>Success Rate</span>
                        <strong>94%</strong>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill success-fill"></div>
                    </div>
                </div>
            </div>

            <!-- Job Role Card -->
            <div class="job-card floating-job">
                <div class="job-icon"><AppIcon name="briefcase-business" :size="22" /></div>
                <div class="job-info">
                    <span>OPEN OPPORTUNITY</span>
                    <h4>Product Designer</h4>
                    <p>Creative Studio · Remote</p>
                </div>
                <div class="job-match">95%</div>
            </div>

            <!-- Match Stats -->
            <div class="stats-card floating-stats">
                <div class="stats-icon"><AppIcon name="trending-up" :size="20" /></div>
                <div>
                    <strong>87% Match Rate</strong>
                    <p>Your profile is growing!</p>
                </div>
            </div>
        </div>
    </main>
    <section class="trust-section">
        <div class="trust-container">
            <div class="trust-heading">
                <span class="trust-label">ONE PLATFORM, MANY POSSIBILITIES</span>
                <h2>
                    Great things happen when
                    <span>talents connect.</span>
                </h2>
                <p>
                    Whether you're looking for opportunities or the right people
                    to collaborate with, your next step starts here.
                </p>
            </div>

            <div class="trust-items">
                <div class="trust-item">
                    <div class="trust-icon"><AppIcon name="sparkles" :size="20" /></div>
                    <div>
                        <h3>For Talents</h3>
                        <p>Showcase your skills and get discovered.</p>
                    </div>
                </div>

                <div class="trust-item">
                    <div class="trust-icon"><AppIcon name="trending-up" :size="20" /></div>
                    <div>
                        <h3>For Recruiters</h3>
                        <p>Discover people with the right potential.</p>
                    </div>
                </div>

                <div class="trust-item">
                    <div class="trust-icon"><AppIcon name="users" :size="20" /></div>
                    <div>
                        <h3>For Collaborators</h3>
                        <p>Find people to build something meaningful.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section id="features" class="features-section">
        <div class="features-container">

            <div class="features-heading">
                <span class="section-label">WHAT YOU CAN DO</span>
                <h2>
                    Everything you need to
                    <span>grow together.</span>
                </h2>
                <p>
                    Discover meaningful connections and unlock new possibilities
                    with tools designed to bring your potential forward.
                </p>
            </div>

            <div class="features-grid">

                <div class="feature-card feature-highlight">
                    <div class="feature-top">
                        <div class="feature-icon"><AppIcon name="sparkles" :size="22" /></div>
                        <span class="feature-number">01</span>
                    </div>
                    <h3>Smart Matching</h3>
                    <p>
                        Find people who share your interests, skills,
                        and ambitions through intelligent matching.
                    </p>
                    <div class="feature-link">
                        Discover your match <AppIcon name="arrow-up-right" :size="14" />
                    </div>
                </div>

                <div class="feature-card">
                    <div class="feature-top">
                        <div class="feature-icon"><AppIcon name="users" :size="22" /></div>
                        <span class="feature-number">02</span>
                    </div>
                    <h3>Talent Discovery</h3>
                    <p>
                        Explore talented individuals, discover their
                        strengths, and find the right people.
                    </p>
                    <div class="feature-link">
                        Explore talents <AppIcon name="arrow-up-right" :size="14" />
                    </div>
                </div>

                <div class="feature-card">
                    <div class="feature-top">
                        <div class="feature-icon"><AppIcon name="briefcase-business" :size="22" /></div>
                        <span class="feature-number">03</span>
                    </div>
                    <h3>Job Opportunities</h3>
                    <p>
                        Discover internships, projects, and career
                        opportunities that match your potential.
                    </p>
                    <div class="feature-link">
                        Find opportunities <AppIcon name="arrow-up-right" :size="14" />
                    </div>
                </div>

                <div class="feature-card">
                    <div class="feature-top">
                        <div class="feature-icon"><AppIcon name="messages-square" :size="22" /></div>
                        <span class="feature-number">04</span>
                    </div>
                    <h3>Build Connections</h3>
                    <p>
                        Connect with like-minded people and turn
                        great ideas into meaningful collaborations.
                    </p>
                    <div class="feature-link">
                        Start connecting <AppIcon name="arrow-up-right" :size="14" />
                    </div>
                </div>

            </div>
        </div>
    </section>
    <section id="how-it-works" class="how-section">
        <div class="how-container">

            <div class="how-heading">
                <span class="section-label">SIMPLE PROCESS</span>
                <h2>
                    Your journey starts with
                    <span>three simple steps.</span>
                </h2>
                <p>
                    From creating your profile to building meaningful
                    connections, getting started is easier than you think.
                </p>
            </div>

            <div class="steps-grid">

                <div class="step-card">
                    <div class="step-visual">
                        <span class="step-number">01</span>
                        <div class="step-icon"><AppIcon name="user-round" :size="22" /></div>
                    </div>
                    <span class="step-tag">CREATE</span>
                    <h3>Create Your Profile</h3>
                    <p>
                        Showcase your skills, interests, experience,
                        and what you're looking for.
                    </p>
                </div>

                <div class="step-card">
                    <div class="step-visual">
                        <span class="step-number">02</span>
                        <div class="step-icon"><AppIcon name="sparkles" :size="22" /></div>
                    </div>
                    <span class="step-tag">DISCOVER</span>
                    <h3>Discover Your Match</h3>
                    <p>
                        Explore talents and opportunities that align
                        with your skills and ambitions.
                    </p>
                </div>

                <div class="step-card">
                    <div class="step-visual">
                        <span class="step-number">03</span>
                        <div class="step-icon"><AppIcon name="trending-up" :size="22" /></div>
                    </div>
                    <span class="step-tag">CONNECT</span>
                    <h3>Connect & Grow</h3>
                    <p>
                        Start conversations, build collaborations,
                        and turn your potential into progress.
                    </p>
                </div>

            </div>

            <div class="how-cta">
                <p>Ready to find your next opportunity?</p>
                <a href="#register" class="how-cta-button">
                    Get Started <AppIcon name="arrow-up-right" :size="14" />
                </a>
            </div>

        </div>
    </section>
    <section id="about" class="about-section">
        <div class="about-container">

            <div class="about-content">
                <span class="section-label">ABOUT TALENT MATCH</span>

                <h2>
                    Your potential deserves
                    <span>the right connection.</span>
                </h2>

                <p>
                    Talent Match is a platform designed to connect
                    talented individuals with people, projects, and
                    opportunities that help them grow.
                </p>

                <p>
                    We believe everyone has something valuable to offer.
                    By bringing the right people together, we make it
                    easier to discover potential and create meaningful
                    possibilities.
                </p>

                <a href="#features" class="about-link">
                    Explore what we offer <AppIcon name="arrow-up-right" :size="14" />
                </a>
            </div>

            <div class="about-visual">
                <div class="about-visual-main">
                    <div class="about-symbol">T<span>M</span></div>
                    <span class="about-small-label">BETTER TOGETHER</span>
                    <h3>Great connections.<br>Greater possibilities.</h3>
                    <p>Find your people. Build your future.</p>
                </div>

                <div class="about-floating-card">
                    <div class="about-floating-icon"><AppIcon name="sparkles" :size="22" /></div>
                    <div>
                        <strong>85%</strong>
                        <span>Potential growth</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section id="register" class="final-cta-section">
        <div class="final-cta-container">

            <div class="cta-decoration cta-decoration-one"></div>
            <div class="cta-decoration cta-decoration-two"></div>

            <span class="cta-label">YOUR NEXT CHAPTER STARTS HERE</span>

            <h2>
                Don't just find opportunities.
                <span>Create them.</span>
            </h2>

            <p>
                Meet talented people, discover new possibilities,
                and take the next step toward your future.
            </p>

            <div class="cta-actions">
                <a href="/login" class="cta-primary">
                    Join Talent Match <AppIcon name="arrow-up-right" :size="14" />
                </a>
                <a href="#features" class="cta-secondary">
                    Explore Features
                </a>
            </div>

            <span class="cta-note">
                Your potential. Your people. Your future.
            </span>
        </div>
    </section>
    <footer class="footer">
        <div class="footer-container">

            <div class="footer-main">
                <div class="footer-brand">
                    <a href="#home" class="footer-logo">
                        Talent<span>Match</span>.
                    </a>

                    <p>
                        Find your people, match your potential,
                        and build your future together.
                    </p>
                </div>

                <div class="footer-column">
                    <h4>Platform</h4>
                    <a href="#features">Features</a>
                    <a href="#how-it-works">How It Works</a>
                    <a href="#about">About Us</a>
                </div>

                <div class="footer-column">
                    <h4>Explore</h4>
                    <a href="#features">Smart Matching</a>
                    <a href="#features">Talent Discovery</a>
                    <a href="#features">Opportunities</a>
                </div>

                <div class="footer-column">
                    <h4>Get Started</h4>
                    <a href="/login">Login</a>
                    <a href="#register">Join Talent Match</a>
                </div>
            </div>

            <div class="footer-bottom">
                <p>© 2026 Talent Match. All rights reserved.</p>
                <span>Made for people with potential.</span>
            </div>
        </div>
    </footer>
</template>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    background: #F8F7F2;
    font-family: Arial, sans-serif;
    color: #172B4D;
    overflow-x: hidden;
}

main {
    min-height: calc(100vh - 80px);
    padding: 40px 8% 70px;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
}

.hero-content {
    max-width: 680px;
    position: relative;
    z-index: 2;
    animation: fadeUp 0.9s ease both;
}

.eyebrow {
    display: inline-block;
    padding: 10px 16px;
    background: #EAF2FF;
    color: #1760B8;
    border-radius: 30px;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 28px;
}

.hero-title {
    font-size: clamp(42px, 6vw, 68px);
    line-height: 1.12;
    letter-spacing: -2px;
    margin-bottom: 24px;
}

.hero-title span {
    color: #1760B8;
}

.hero-description {
    color: #68758A;
    font-size: 17px;
    line-height: 1.8;
    max-width: 490px;
    margin-bottom: 32px;
    animation: fadeUp 0.9s 0.2s ease both;
}

.hero-actions {
    display: flex;
    gap: 14px;
    animation: fadeUp 0.9s 0.35s ease both;
}

.hero-actions button,
.hero-actions a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 15px 24px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s ease;
    text-decoration: none;
}

.primary-btn {
    background: #1760B8;
    color: white;
    border: 1px solid #1760B8;
}

.primary-btn:hover {
    background: #124B91;
    transform: translateY(-4px);
    box-shadow: 0 10px 25px #1760B833;
}

.primary-btn span {
    margin-left: 10px;
}

.secondary-btn {
    background: transparent;
    color: #172B4D;
    border: 1px solid #D8DFE9;
}

.secondary-btn:hover {
    background: #EAF2FF;
    transform: translateY(-4px);
}

.hero-note {
    margin-top: 32px;
    color: #8993A3;
    font-size: 13px;
    animation: fadeUp 0.9s 0.5s ease both;
}

.online-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    background: #42B883;
    border-radius: 50%;
    margin-right: 8px;
}

.hero-decoration {
    position: absolute;
    right: 8%;
    top: 50%;
    transform: translateY(-50%);
    width: 360px;
    height: 360px;
}

cle {
    position: absolute;
    border-radius: 50%;
    animation: float 6s ease-in-out infinite;
}

    @media (max-width: 900px) {
    .hero-decoration {
        opacity: 0.2;
        right: -100px;
    }

    .hero-content {
        max-width: 100%;
    }
}

@media (max-width: 600px) {
    main {
        padding: 90px 6%;
    }

    .hero-title {
        letter-spacing: -1px;
    }

    .hero-actions {
        flex-wrap: wrap;
    }

    .hero-decoration {
        display: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation: none !important;
        transition: none !important;
        scroll-behavior: auto !important;
    }
}

/* =================================
   TALENT MATCH FLOATING DASHBOARD
================================= */

.hero-decoration {
    position: absolute;
    right: 7%;
    top: 50%;
    transform: translateY(-50%);
    width: 460px;
    height: 430px;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 1;
}

/* MAIN TALENT PROFILE */

.talent-card {
    position: absolute;
    width: 340px;
    padding: 25px;
    background: #FFFFFF;
    border: 1px solid #E8EDF5;
    border-radius: 20px;
    box-shadow: 0 25px 70px rgba(23, 43, 77, 0.12);
    z-index: 2;
}

.main-card {
    top: 65px;
    left: 45px;
    animation: talentFloat 5s ease-in-out infinite;
}

.card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.match-label {
    color: #1760B8;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

.match-percent {
    padding: 7px 11px;
    background: #EAF2FF;
    color: #1760B8;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
}

.profile-info {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-top: 25px;
}

.avatar {
    width: 54px;
    height: 54px;
    flex-shrink: 0;
    border-radius: 15px;
    background: linear-gradient(135deg, #1760B8, #80B5F5);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 17px;
    font-weight: 800;
}

.profile-info h3 {
    font-size: 15px;
    color: #172B4D;
    margin-bottom: 6px;
}

.profile-info p {
    color: #8993A3;
    font-size: 12px;
}

.divider {
    height: 1px;
    background: #EDF0F5;
    margin: 22px 0;
}

.skill-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.skill-tags span {
    padding: 8px 11px;
    border-radius: 7px;
    background: #F1F5FB;
    color: #52647D;
    font-size: 10px;
    font-weight: 600;
}

/* SUCCESS RATE */

.success-section {
    margin-top: 25px;
}

.success-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    color: #68758A;
    font-size: 12px;
}

.success-heading strong {
    color: #1760B8;
    font-size: 14px;
}

.progress-track {
    height: 8px;
    width: 100%;
    background: #EAF0F8;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    width: 94%;
    background: linear-gradient(90deg, #1760B8, #70A9EF);
    border-radius: 20px;
    animation: progressAppear 1.5s ease both;
}

/* JOB OPPORTUNITY CARD */

.floating-job {
    position: absolute;
    top: 5px;
    right: -5px;
    width: 300px;
    padding: 17px;
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    border: 1px solid #E8EDF5;
    border-radius: 16px;
    box-shadow: 0 15px 40px rgba(23, 43, 77, 0.10);
    z-index: 3;
    animation: jobFloat 4s ease-in-out infinite;
}

.job-icon {
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #EAF2FF;
    color: #1760B8;
    border-radius: 12px;
    font-size: 20px;
}

.job-info {
    flex: 1;
    min-width: 0;
}

.job-info span {
    color: #1760B8;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.7px;
}

.job-info h4 {
    color: #172B4D;
    font-size: 13px;
    margin: 6px 0;
}

.job-info p {
    color: #8993A3;
    font-size: 10px;
}

.job-match {
    color: #1760B8;
    font-size: 13px;
    font-weight: 800;
}

/* MATCH RATE CARD */

.floating-stats {
    position: absolute;
    bottom: 5px;
    left: 0;
    padding: 17px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    border: 1px solid #E8EDF5;
    border-radius: 15px;
    box-shadow: 0 15px 40px rgba(23, 43, 77, 0.10);
    z-index: 4;
    animation: statsFloat 4.5s ease-in-out infinite;
}

.stats-icon {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #E8F8F0;
    color: #25A56A;
    border-radius: 12px;
    font-size: 20px;
}

.stats-card strong {
    color: #172B4D;
    font-size: 12px;
}

.stats-card p {
    margin-top: 5px;
    color: #8993A3;
    font-size: 10px;
}

/* ANIMATION */

@keyframes talentFloat {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-12px);
    }
}

@keyframes jobFloat {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-9px);
    }
}

@keyframes statsFloat {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(9px);
    }
}

@keyframes progressAppear {
    from {
        width: 0;
    }
    to {
        width: 94%;
    }
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .hero-decoration {
        right: -100px;
        opacity: 0.3;
    }
}

@media (max-width: 900px) {
    .hero-decoration {
        display: none;
    }
}


/* FEATURES SECTION */
.features-section {
    padding: 110px 8%;
    background: #F8F7F2;
}

.features-container {
    max-width: 1440px;
    margin: 0 auto;
}

.features-heading {
    max-width: 650px;
    margin-bottom: 55px;
}

.section-label {
    display: inline-block;
    color: #1760B8;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
    margin-bottom: 18px;
}

.features-heading h2 {
    color: #172B4D;
    font-size: clamp(34px, 4vw, 49px);
    line-height: 1.15;
    letter-spacing: -1.8px;
    margin: 0 0 18px;
}

.features-heading h2 span {
    color: #1760B8;
}

.features-heading p {
    color: #718096;
    font-size: 16px;
    line-height: 1.8;
    max-width: 540px;
    margin: 0;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.feature-card {
    position: relative;
    padding: 32px;
    min-height: 245px;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    background: #FFFFFF;
    border: 1px solid #E9EDF3;
    border-radius: 20px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.feature-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 18px 40px rgba(23, 43, 77, 0.08);
}

.feature-highlight {
    background: #EAF2FF;
    border-color: #EAF2FF;
}

.feature-top {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 27px;
}

.feature-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #EAF2FF;
    color: #1760B8;
    border-radius: 14px;
    font-size: 23px;
    font-weight: 700;
}

.feature-highlight .feature-icon {
    background: #FFFFFF;
}

.feature-number {
    color: #A0AEC0;
    font-size: 12px;
    font-weight: 700;
}

.feature-card h3 {
    color: #172B4D;
    font-size: 21px;
    margin: 0 0 12px;
}

.feature-card p {
    color: #718096;
    font-size: 14px;
    line-height: 1.8;
    max-width: 390px;
    margin: 0 0 24px;
}

.feature-link {
    display: flex;
    align-items: center;
    gap: 9px;
    color: #1760B8;
    font-size: 13px;
    font-weight: 700;
    margin-top: auto;
}

.feature-link span {
    transition: transform 0.25s ease;
}

.feature-card:hover .feature-link span {
    transform: translate(3px, -3px);
}

@media (max-width: 900px) {
    .features-section {
        padding: 85px 5%;
    }

    .features-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .features-grid {
        grid-template-columns: 1fr;
    }

    .feature-card {
        padding: 25px;
        min-height: 220px;
    }

    .features-heading h2 {
        letter-spacing: -1px;
    }
}

/* ABOUT VISUAL */

.about-visual {
    min-height: 390px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}

.about-main-card {
    width: 360px;
    background: #FFFFFF;
    padding: 30px;
    border: 1px solid #E8EDF5;
    border-radius: 22px;
    box-shadow: 0 25px 65px rgba(23, 43, 77, 0.09);
    animation: aboutFloat 5s ease-in-out infinite;
    z-index: 2;
}

.about-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.about-card-header > span:first-child {
    color: #8993A3;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

.about-status {
    color: #25A56A;
    font-size: 11px;
    font-weight: 700;
}

.about-avatar-group {
    display: flex;
    margin-top: 30px;
    margin-bottom: 25px;
}

.about-avatar {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 12px;
    font-weight: 800;
    border: 3px solid white;
    margin-right: -8px;
}

.avatar-blue {
    background: #1760B8;
}

.avatar-purple {
    background: #8B6BE8;
}

.avatar-green {
    background: #42B883;
}

.avatar-orange {
    background: #E9A45B;
}

.about-main-card h3 {
    font-size: 24px;
    color: #172B4D;
    margin-bottom: 10px;
}

.about-main-card > p {
    color: #8993A3;
    font-size: 13px;
    line-height: 1.7;
}

.about-progress {
    margin-top: 28px;
}

.about-progress > div:first-child {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 12px;
    color: #68758A;
}

.about-progress strong {
    color: #1760B8;
}

.about-progress-track {
    height: 8px;
    background: #EAF0F8;
    border-radius: 20px;
    overflow: hidden;
}

.about-progress-fill {
    height: 100%;
    width: 85%;
    background: linear-gradient(90deg, #1760B8, #70A9EF);
    border-radius: 20px;
    animation: aboutProgress 1.5s ease both;
}

.about-floating-card {
    position: absolute;
    bottom: 5px;
    right: -15px;
    background: white;
    padding: 17px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 15px 40px rgba(23, 43, 77, 0.12);
    z-index: 3;
    animation: aboutCardFloat 4s ease-in-out infinite;
}

.about-floating-icon {
    width: 43px;
    height: 43px;
    background: #EAF2FF;
    color: #1760B8;
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 20px;
}

.about-floating-card strong,
.about-floating-card span {
    display: block;
}

.about-floating-card strong {
    color: #172B4D;
    font-size: 12px;
}

.about-floating-card span {
    color: #8993A3;
    font-size: 10px;
    margin-top: 5px;
}

/* ABOUT ANIMATION */

@keyframes aboutFloat {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

@keyframes aboutCardFloat {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(9px);
    }
}

@keyframes aboutProgress {
    from {
        width: 0;
    }
    to {
        width: 85%;
    }
}

/* RESPONSIVE */

@media (max-width: 900px) {
    .about-container {
        grid-template-columns: 1fr;
        gap: 45px;
    }

    .about-content {
        max-width: 100%;
    }

    .about-visual {
        min-height: 390px;
    }
}

@media (max-width: 600px) {
    .about-section {
        padding: 75px 6%;
    }

    .about-main-card {
        width: min(340px, 90%);
        padding: 24px;
    }

    .about-floating-card {
        right: 0;
        bottom: -10px;
    }
}

/* TRUST SECTION */
.trust-section {
    padding: 100px 8%;
    background: #FFFFFF;
}

.trust-container {
    max-width: 1440px;
    margin: 0 auto;
}

.trust-heading {
    max-width: 650px;
    margin-bottom: 55px;
}

.trust-label {
    display: inline-block;
    color: #1760B8;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.5px;
    margin-bottom: 18px;
}

.trust-heading h2 {
    color: #172B4D;
    font-size: clamp(32px, 4vw, 48px);
    line-height: 1.15;
    letter-spacing: -1.8px;
    margin: 0 0 18px;
}

.trust-heading h2 span {
    color: #1760B8;
}

.trust-heading p {
    color: #718096;
    font-size: 16px;
    line-height: 1.8;
    max-width: 540px;
    margin: 0;
}

.trust-items {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.trust-item {
    display: flex;
    align-items: flex-start;
    gap: 17px;
    padding: 25px;
    background: #F8F7F2;
    border: 1px solid #EEF0F4;
    border-radius: 18px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.trust-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(23, 43, 77, 0.07);
}

.trust-icon {
    width: 45px;
    height: 45px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: #EAF2FF;
    color: #1760B8;
    font-size: 22px;
    font-weight: 700;
}

.trust-item h3 {
    color: #172B4D;
    font-size: 16px;
    margin: 2px 0 8px;
}

.trust-item p {
    color: #718096;
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
}

@media (max-width: 900px) {
    .trust-items {
        grid-template-columns: 1fr;
    }

    .trust-section {
        padding: 75px 5%;
    }
}

@media (max-width: 600px) {
    .trust-heading h2 {
        letter-spacing: -1px;
    }

    .trust-item {
        padding: 20px;
    }
}

/* HOW IT WORKS */
.how-section {
    padding: 110px 8%;
    background: #FFFFFF;
}

.how-container {
    max-width: 1440px;
    margin: 0 auto;
}

.how-heading {
    max-width: 650px;
    margin-bottom: 65px;
}

.how-heading h2 {
    color: #172B4D;
    font-size: clamp(34px, 4vw, 49px);
    line-height: 1.15;
    letter-spacing: -1.8px;
    margin: 0 0 18px;
}

.how-heading h2 span {
    color: #1760B8;
}

.how-heading p {
    color: #718096;
    font-size: 16px;
    line-height: 1.8;
    max-width: 540px;
    margin: 0;
}

.steps-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
}

.step-card {
    position: relative;
    padding: 28px;
    border: 1px solid #E9EDF3;
    border-radius: 20px;
    background: #FFFFFF;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.step-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 18px 40px rgba(23, 43, 77, 0.07);
}

.step-visual {
    height: 145px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #EAF2FF;
    border-radius: 15px;
    margin-bottom: 27px;
    overflow: hidden;
}

.step-number {
    position: absolute;
    top: 12px;
    left: 15px;
    color: #8BAEDB;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1px;
}

.step-icon {
    width: 68px;
    height: 68px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    background: #1760B8;
    border-radius: 20px;
    font-size: 32px;
    box-shadow: 0 10px 25px rgba(23, 96, 184, 0.2);
}

.step-tag {
    color: #1760B8;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.step-card h3 {
    color: #172B4D;
    font-size: 20px;
    margin: 12px 0 10px;
}

.step-card p {
    color: #718096;
    font-size: 14px;
    line-height: 1.8;
    margin: 0;
}

.how-cta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-top: 45px;
    padding: 25px 30px;
    background: #F8F7F2;
    border-radius: 16px;
}

.how-cta p {
    color: #172B4D;
    font-size: 15px;
    font-weight: 700;
    margin: 0;
}

.how-cta-button {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 13px 20px;
    color: #FFFFFF;
    background: #1760B8;
    border-radius: 9px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: background 0.25s ease, transform 0.25s ease;
}

.how-cta-button:hover {
    background: #124B91;
    transform: translateY(-2px);
}

@media (max-width: 900px) {
    .how-section {
        padding: 85px 5%;
    }

    .steps-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .steps-grid {
        grid-template-columns: 1fr;
    }

    .how-cta {
        align-items: flex-start;
        flex-direction: column;
    }

    .how-heading h2 {
        letter-spacing: -1px;
    }
}

/* ABOUT SECTION */
.about-section {
    padding: 110px 8%;
    background: #F8F7F2;
}

.about-container {
    max-width: 1440px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr 0.9fr;
    align-items: center;
    gap: 90px;
}

.about-content h2 {
    color: #172B4D;
    font-size: clamp(34px, 4vw, 49px);
    line-height: 1.15;
    letter-spacing: -1.8px;
    margin: 0 0 24px;
}

.about-content h2 span {
    color: #1760B8;
}

.about-content p {
    color: #718096;
    font-size: 15px;
    line-height: 1.9;
    margin: 0 0 16px;
    max-width: 560px;
}

.about-link {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-top: 17px;
    color: #1760B8;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
}

.about-link span {
    transition: transform 0.25s ease;
}

.about-link:hover span {
    transform: translate(3px, -3px);
}

.about-visual {
    position: relative;
    padding: 25px;
}

.about-visual-main {
    min-height: 340px;
    padding: 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: #1760B8;
    border-radius: 26px;
    box-shadow: 0 25px 55px rgba(23, 96, 184, 0.16);
}

.about-symbol {
    color: #FFFFFF;
    font-size: 55px;
    font-weight: 900;
    letter-spacing: -5px;
    margin-bottom: 30px;
}

.about-symbol span {
    color: #9FC7FF;
}

.about-small-label {
    color: #C8DEFF;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
    margin-bottom: 15px;
}

.about-visual-main h3 {
    color: #FFFFFF;
    font-size: 30px;
    line-height: 1.25;
    letter-spacing: -1px;
    margin: 0 0 15px;
}

.about-visual-main p {
    color: #D7E7FF;
    font-size: 13px;
    margin: 0;
}

.about-floating-card {
    position: absolute;
    right: -5px;
    bottom: 0;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 17px 22px;
    background: #FFFFFF;
    border: 1px solid #EEF0F4;
    border-radius: 17px;
    box-shadow: 0 15px 40px rgba(23, 43, 77, 0.1);
}

.about-floating-icon {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1760B8;
    background: #EAF2FF;
    border-radius: 12px;
    font-size: 20px;
}

.about-floating-card strong,
.about-floating-card span {
    display: block;
}

.about-floating-card strong {
    color: #172B4D;
    font-size: 19px;
}

.about-floating-card span {
    color: #718096;
    font-size: 11px;
    margin-top: 3px;
}

/* FINAL CTA */
.final-cta-section {
    position: relative;
    overflow: hidden;
    padding: 100px 8%;
    background: #172B4D;
    text-align: center;
}

.final-cta-container {
    position: relative;
    z-index: 2;
    max-width: 850px;
    margin: 0 auto;
}

.cta-label {
    display: inline-block;
    color: #9FC7FF;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.7px;
    margin-bottom: 22px;
}

.final-cta-container h2 {
    color: #FFFFFF;
    font-size: clamp(36px, 5vw, 58px);
    line-height: 1.13;
    letter-spacing: -2px;
    margin: 0 auto 22px;
}

.final-cta-container h2 span {
    color: #82B6FF;
}

.final-cta-container > p {
    color: #C2CCDC;
    font-size: 15px;
    line-height: 1.8;
    max-width: 570px;
    margin: 0 auto;
}

.cta-actions {
    display: flex;
    justify-content: center;
    gap: 13px;
    margin-top: 35px;
}

.cta-primary,
.cta-secondary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 15px 22px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.25s ease;
}

.cta-primary {
    color: #1760B8;
    background: #FFFFFF;
}

.cta-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.cta-secondary {
    color: #FFFFFF;
    border: 1px solid rgba(255, 255, 255, 0.25);
}

.cta-secondary:hover {
    background: rgba(255, 255, 255, 0.1);
}

.cta-note {
    display: block;
    color: #AAB8CC;
    font-size: 11px;
    margin-top: 28px;
}

.cta-decoration {
    position: absolute;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 50%;
    pointer-events: none;
}

.cta-decoration-one {
    width: 380px;
    height: 380px;
    top: -210px;
    left: -100px;
}

.cta-decoration-two {
    width: 500px;
    height: 500px;
    right: -220px;
    bottom: -300px;
}

/* FOOTER */
.footer {
    padding: 65px 8% 25px;
    background: #FFFFFF;
}

.footer-container {
    max-width: 1440px;
    margin: 0 auto;
}

.footer-main {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr;
    gap: 45px;
    padding-bottom: 55px;
}

.footer-logo {
    display: inline-block;
    color: #172B4D;
    font-size: 24px;
    font-weight: 900;
    letter-spacing: -1px;
    text-decoration: none;
}

.footer-logo span {
    color: #1760B8;
}

.footer-brand p {
    color: #718096;
    font-size: 13px;
    line-height: 1.8;
    max-width: 270px;
    margin-top: 16px;
}

.footer-column {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 14px;
}

.footer-column h4 {
    color: #172B4D;
    font-size: 13px;
    margin: 5px 0 5px;
}

.footer-column a {
    color: #718096;
    font-size: 12px;
    text-decoration: none;
    transition: color 0.2s ease;
}

.footer-column a:hover {
    color: #1760B8;
}

.footer-bottom {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding-top: 23px;
    border-top: 1px solid #EDF0F4;
}

.footer-bottom p,
.footer-bottom span {
    color: #8A96A8;
    font-size: 11px;
    margin: 0;
}

/* RESPONSIVE */
@media (max-width: 900px) {
    .about-container {
        grid-template-columns: 1fr;
        gap: 45px;
    }

    .about-visual {
        max-width: 600px;
        width: 100%;
        margin: 0 auto;
    }

    .footer-main {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .about-section,
    .final-cta-section {
        padding: 75px 5%;
    }

    .about-visual-main {
        min-height: 300px;
        padding: 28px;
    }

    .about-floating-card {
        right: -5px;
        bottom: -15px;
    }

    .final-cta-container h2 {
        letter-spacing: -1px;
    }

    .cta-actions {
        flex-direction: column;
    }

    .cta-actions a {
        width: 100%;
    }

    .footer {
        padding: 55px 5% 25px;
    }

    .footer-main {
        grid-template-columns: 1fr 1fr;
        gap: 35px 20px;
    }

    .footer-brand {
        grid-column: 1 / -1;
    }

    .footer-bottom {
        flex-direction: column;
    }
}
</style>
