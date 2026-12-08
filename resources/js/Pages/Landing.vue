<template>
  <div class="landing-root" :class="{ dark: isDark }">
    <!-- ── Animated Mesh Background ── -->


    <!-- ── Navigation ── -->
    <nav class="nav" :class="{ 'nav-scrolled': scrolled }">
      <div class="nav-inner">
        <!-- Logo -->
        <router-link to="/" class="nav-logo group">
          <AppLogo :size="36" />
          <span class="nav-logo-text">Gestio</span>
        </router-link>

        <!-- Desktop links -->
        <div class="nav-links">
          <a href="#features" class="nav-link" @click.prevent="scrollTo('features')">Fonctionnalités</a>
          <a href="#how" class="nav-link" @click.prevent="scrollTo('how')">Comment ça marche</a>
          <a href="#pricing" class="nav-link" @click.prevent="scrollTo('pricing')">Tarifs</a>
        </div>

        <!-- Actions -->
        <div class="nav-actions">
          <div class="landing-theme-toggle">
            <ThemeToggle button-class="landing-theme-trigger" />
          </div>
          <router-link to="/login" class="nav-login">Connexion</router-link>
          <router-link to="/register" class="btn-primary nav-cta">
            Démarrer gratuitement
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd"/></svg>
          </router-link>
        </div>

        <!-- Mobile hamburger -->
        <button class="nav-hamburger" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen" aria-label="Ouvrir le menu">
          <span></span><span></span><span></span>
        </button>
      </div>

      <!-- Mobile menu -->
      <div class="mobile-menu" :class="{ 'mobile-open': mobileOpen }">
        <a href="#features" class="mobile-link" @click="mobileOpen = false; scrollTo('features')">Fonctionnalités</a>
        <a href="#how" class="mobile-link" @click="mobileOpen = false; scrollTo('how')">Comment ça marche</a>
        <a href="#pricing" class="mobile-link" @click="mobileOpen = false; scrollTo('pricing')">Tarifs</a>
        <div class="mobile-theme">
          <span class="mobile-theme-label">Apparence</span>
          <div class="mobile-theme-options">
            <button
              v-for="opt in themeOptions"
              :key="opt.value"
              type="button"
              class="mobile-theme-option"
              :class="{ active: theme === opt.value }"
              @click="setTheme(opt.value)"
            >
              {{ opt.label }}
            </button>
          </div>
        </div>
        <div class="mobile-actions">
          <router-link to="/login" class="btn-ghost w-full text-center">Connexion</router-link>
          <router-link to="/register" class="btn-primary w-full text-center">Démarrer gratuitement</router-link>
        </div>
      </div>
    </nav>

    <!-- ── HERO ── -->
    <section class="hero">
      <div class="hero-inner">
        <!-- Badge -->
        <!-- <div class="hero-badge" ref="heroBadge">
          <span class="badge-dot"></span>
        </div> -->

        <!-- Heading -->
        <h1 class="hero-h1" ref="heroH1">
          <span class="hero-line">Gérez votre</span>
          <span class="hero-line hero-accent">entreprise</span>
          <span class="hero-line">avec précision</span>
        </h1>

        <p class="hero-sub" ref="heroSub">
          Facturation intelligente, gestion de stock en temps réel, CRM clients et tableau de bord analytique.
          Tout ce dont votre PME a besoin, dans une seule plateforme.
        </p>

        <!-- CTA Buttons -->
        <div class="hero-ctas" ref="heroCtas">
          <router-link to="/register" class="btn-primary btn-xl hero-cta-main">
            <svg viewBox="0 0 20 20" fill="currentColor" class="btn-icon"><path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/></svg>
            Démarrer gratuitement
          </router-link>
          <router-link to="/login" class="btn-ghost btn-xl">
            <svg viewBox="0 0 20 20" fill="currentColor" class="btn-icon"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd"/></svg>
            Voir une démo
          </router-link>
        </div>

        <!-- Trust signals -->
        <div class="hero-trust" ref="heroTrust">
          <span class="trust-text">Facturation, stock, clients et paiements dans un seul espace.</span>
        </div>
      </div>
    </section>

    <!-- ── Stats Bar ── -->
    <section class="stats-bar" ref="statsBarRef">
      <div class="stats-inner">
        <div v-for="stat in stats" :key="stat.label" class="stat-item">
          <span class="stat-num">{{ stat.value }}</span>
          <span class="stat-label">{{ stat.label }}</span>
        </div>
      </div>
    </section>

    <!-- ── Features Bento ── -->
    <section class="section features-section" id="features" ref="featuresRef">
      <div class="section-inner">
        <div class="section-label">Fonctionnalités</div>
        <h2 class="section-title">Tout ce dont vous avez besoin,<br><span class="hero-accent-inline">rien de superflu</span></h2>
        <p class="section-sub">Une suite intégrée pensée pour les PME africaines. Rapide, fiable et intuitive.</p>

        <div class="bento-grid">
          <!-- Large card -->
          <div class="bento-card bento-large" ref="bento0">
            <div class="bento-icon-wrap green">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15a2.25 2.25 0 012.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/></svg>
            </div>
            <h3 class="bento-title">Facturation complète</h3>
            <p class="bento-desc">Devis → Bon de livraison → Facture → Paiement en quelques clics. Taxes multiples, remises, acomptes et PDF professionnel.</p>
            <div class="bento-preview invoice-preview">
              <div class="inv-row" v-for="n in 3" :key="n">
                <div class="inv-col inv-num"></div>
                <div class="inv-col inv-client"></div>
                <div class="inv-col inv-amount"></div>
                <div class="inv-col inv-badge" :class="['badge-green','badge-amber','badge-blue'][n-1]"></div>
              </div>
            </div>
          </div>

          <!-- Stock -->
          <div class="bento-card bento-medium" ref="bento1">
            <div class="bento-icon-wrap blue">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
            </div>
            <h3 class="bento-title">Gestion de stock</h3>
            <p class="bento-desc">Alertes de seuil, traçabilité des mouvements, multi-entrepôts. Ne manquez plus jamais d'un article.</p>
            <div class="stock-meter">
              <div v-for="(item, i) in stockItems" :key="i" class="stock-row">
                <span class="stock-name">{{ item.name }}</span>
                <div class="stock-bar-wrap"><div class="stock-bar-fill" :style="{ width: item.pct + '%', background: item.color }"></div></div>
                <span class="stock-qty">{{ item.qty }}</span>
              </div>
            </div>
          </div>

          <!-- Analytics -->
          <div class="bento-card bento-medium" ref="bento2">
            <div class="bento-icon-wrap violet">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
            </div>
            <h3 class="bento-title">Analytics temps réel</h3>
            <p class="bento-desc">CA, marges, top produits, clients les plus rentables. Décidez avec des données, pas des intuitions.</p>
            <div class="mini-chart">
              <svg viewBox="0 0 120 50" fill="none" preserveAspectRatio="none">
                <path d="M0 40 L10 32 L20 36 L30 20 L40 25 L50 12 L60 18 L70 8 L80 14 L90 5 L100 10 L110 4 L120 8 L120 50 L0 50 Z" fill="rgba(139,92,246,0.12)"/>
                <path d="M0 40 L10 32 L20 36 L30 20 L40 25 L50 12 L60 18 L70 8 L80 14 L90 5 L100 10 L110 4 L120 8" stroke="#8b5cf6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>

          <!-- CRM -->
          <div class="bento-card bento-small" ref="bento3">
            <div class="bento-icon-wrap rose">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
            </div>
            <h3 class="bento-title">CRM Clients</h3>
            <p class="bento-desc">Historique complet, soldes, crédits et documents par client.</p>
          </div>

          <!-- POS -->
          <div class="bento-card bento-small" ref="bento4">
            <div class="bento-icon-wrap amber">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
            </div>
            <h3 class="bento-title">Point de Vente</h3>
            <p class="bento-desc">Caisse rapide, paiement espèces / mobile money, tickets imprimables.</p>
          </div>

          <!-- Multi-tenant -->
          <div class="bento-card bento-small" ref="bento5">
            <div class="bento-icon-wrap teal">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
            </div>
            <h3 class="bento-title">Multi-tenant sécurisé</h3>
            <p class="bento-desc">Isolation stricte des données par entreprise. RGPD-ready.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ── How it Works ── -->
    <section class="section how-section" id="how" ref="howRef">
      <div class="section-inner">
        <div class="section-label">Démarrage rapide</div>
        <h2 class="section-title">Opérationnel en <em>moins de 5 minutes</em></h2>
        <p class="section-sub">Aucune installation, aucune configuration complexe. Juste créer votre compte et commencer.</p>

        <div class="steps-grid">
          <div class="step" v-for="(step, i) in steps" :key="i" ref="stepRefs">
            <div class="step-num">{{ String(i + 1).padStart(2, '0') }}</div>
            <div class="step-icon-wrap" :class="step.color">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" v-html="step.icon"></svg>
            </div>
            <h3 class="step-title">{{ step.title }}</h3>
            <p class="step-desc">{{ step.desc }}</p>
            <div class="step-connector" v-if="i < steps.length - 1"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- ── Pricing / CTA ── -->
    <section class="section pricing-section" id="pricing" ref="pricingRef">
      <div class="pricing-bg-blob"></div>
      <div class="section-inner">
        <div class="section-label">Tarification simple</div>
        <h2 class="section-title">Des plans pour <em>chaque étape</em></h2>
        <p class="section-sub">Commencez gratuitement, évoluez quand vous voulez. 14 jours d'essai complet, sans carte bancaire.</p>

        <div class="pricing-toggle">
          <button @click="billingCycle = 'monthly'" :class="{ active: billingCycle === 'monthly' }">Mensuel</button>
          <button @click="billingCycle = 'annual'" :class="{ active: billingCycle === 'annual' }">Annuel <span class="save-badge">-2 mois</span></button>
        </div>

        <p v-if="pricingPlansLoading" class="section-sub">Chargement des tarifs…</p>
        <div v-else>
          <p v-if="pricingError" class="section-sub" role="alert" style="margin-bottom:16px;">
            {{ pricingError }}
            <button type="button" class="nav-link" @click="fetchPricingPlans">Réessayer</button>
          </p>
          <div class="pricing-grid">
          <div
            v-for="plan in displayPlans"
            :key="plan.slug"
            class="pricing-card"
            :class="{ 'pricing-card--featured': plan.featured }"
          >
            <div v-if="plan.featured || plan.slug === 'free'" class="pricing-badge-slot">
              <div v-if="plan.featured" class="pricing-badge">Le plus populaire</div>
              <div v-else class="pricing-badge pricing-badge--free">Pour démarrer</div>
            </div>
            <div class="pricing-header">
              <h3 class="pricing-name">{{ plan.name }}</h3>
              <div class="pricing-amount">
                <span v-if="plan.oldPriceLabel" class="pricing-old-price">{{ plan.oldPriceLabel }}</span>
                <span class="pricing-price">{{ plan.priceLabel }}</span>
                <span v-if="plan.priceLabel !== 'Sur demande'" class="pricing-currency">FCFA</span>
                <span v-if="plan.price > 0" class="pricing-period">{{ plan.periodLabel }}</span>
              </div>
              <p class="pricing-sub-desc">{{ plan.desc }}</p>
            </div>
            <ul class="pricing-features">
              <li v-for="f in plan.features" :key="f">
                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/></svg>
                {{ f }}
              </li>
              <li class="pricing-quota">{{ plan.quotas }}</li>
            </ul>
            <component
              :is="plan.ctaExternal ? 'a' : 'router-link'"
              :to="!plan.ctaExternal ? plan.ctaLink : undefined"
              :href="plan.ctaExternal ? plan.ctaLink : undefined"
              :target="plan.ctaExternal ? '_blank' : undefined"
              :rel="plan.ctaExternal ? 'noopener noreferrer' : undefined"
              class="btn-primary btn-xl pricing-cta"
              :class="{ 'pricing-cta--ghost': !plan.featured }"
            >
              {{ plan.cta }}
              <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd"/></svg>
            </component>
            <p v-if="plan.note || (billingCycle === 'annual' && plan.price > 0)" class="pricing-note">{{ (billingCycle === 'annual' && plan.price > 0) ? '12 mois pour le prix de 10 · sans carte requise' : plan.note }}</p>
          </div>
        </div>
        </div>

        <div class="pricing-extras">
          <component
            :is="extra.link ? 'a' : 'div'"
            v-for="extra in pricingExtras"
            :key="extra.title"
            :href="extra.link"
            target="_blank"
            rel="noopener noreferrer"
            class="extra-item"
            :class="{ 'extra-item--link': extra.link }"
          >
            <div class="extra-icon-wrap" :class="extra.color">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" v-html="extra.icon"></svg>
            </div>
            <div>
              <p class="extra-title">{{ extra.title }}</p>
              <p class="extra-desc">{{ extra.desc }}</p>
              <div v-if="extra.links" class="extra-links">
                <a
                  v-for="l in extra.links"
                  :key="l.label"
                  :href="l.href"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="extra-link"
                >{{ l.label }}</a>
              </div>
            </div>
          </component>
        </div>
      </div>
    </section>

    <!-- ── Final CTA ── -->
    <section class="final-cta-section" ref="finalCtaRef">
      <div class="final-cta-inner">
        <h2 class="final-cta-title">Prêt à simplifier<br><span class="hero-accent-inline">votre gestion ?</span></h2>
        <p class="final-cta-sub">Créez votre compte et commencez à organiser votre facturation et votre stock.</p>
        <div class="final-cta-buttons">
          <router-link to="/register" class="btn-primary btn-xl">
            Démarrer gratuitement
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd"/></svg>
          </router-link>
          <router-link to="/login" class="btn-ghost btn-xl">Connexion</router-link>
        </div>
      </div>
    </section>

    <!-- ── Footer ── -->
    <footer class="landing-footer">
      <div class="footer-inner">
        <div class="footer-brand">
          <div class="footer-logo group">
            <AppLogo :size="36" />
            <span class="nav-logo-text">Gestio</span>
          </div>
          <p class="footer-tagline">La plateforme de gestion d'entreprise conçue pour les PME.</p>
          <div class="footer-contact">
            <a class="footer-contact-link" href="https://wa.me/22394147375?text=Bonjour%2C%20j%27ai%20besoin%20d%27aide%20concernant%20Gestio%20CORPORATE." target="_blank" rel="noopener noreferrer">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
              WhatsApp : +223 94 14 73 75
            </a>
            <a class="footer-contact-link" href="mailto:contact@gestio.app">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
              contact@gestio.app
            </a>
          </div>        </div>
        <div class="footer-links">
          <div class="footer-col">
            <p class="footer-col-title">Produit</p>
            <a href="#features" @click.prevent="scrollTo('features')">Fonctionnalités</a>
            <a href="#pricing" @click.prevent="scrollTo('pricing')">Tarifs</a>
            <router-link to="/login">Connexion</router-link>
            <router-link to="/register">Démarrer gratuitement</router-link>
          </div>
          <div class="footer-col">
            <p class="footer-col-title">Contact</p>
            <a href="https://wa.me/22394147375?text=Bonjour%2C%20j%27ai%20besoin%20d%27aide%20concernant%20Gestio%20CORPORATE." target="_blank" rel="noopener noreferrer">WhatsApp</a>
            <a href="mailto:contact@gestio.app">Email</a>
            <span class="footer-muted">Bamako, Mali</span>
          </div>
          <div class="footer-col">
            <p class="footer-col-title">Légal</p>
            <router-link to="/confidentialite">Confidentialité</router-link>
            <router-link to="/conditions">Conditions d'utilisation</router-link>
            <router-link to="/cookies">Cookies</router-link>
          </div>
        </div>
      </div>
      <div class="footer-bottom">
        <p>© 2026 Gestio. Tous droits réservés.</p>
        <span class="footer-trust">Support WhatsApp &amp; email · Mali</span>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import axios from 'axios';
import AppLogo from '../Components/AppLogo.vue';
import ThemeToggle from '../Components/ThemeToggle.vue';
import { useTheme } from '../composables/useTheme';

// ── Theme ──
const { current: theme, isDark, setTheme } = useTheme();
const themeOptions = [
  { value: 'system', label: 'Auto' },
  { value: 'light', label: 'Clair' },
  { value: 'dark', label: 'Sombre' },
];

// ── Scroll state ──
const scrolled = ref(false);
const mobileOpen = ref(false);

// ── Refs ──
const heroBadge = ref(null);
const heroH1 = ref(null);
const heroSub = ref(null);
const heroCtas = ref(null);
const heroTrust = ref(null);
const mockupRef = ref(null);
const statsBarRef = ref(null);
const featuresRef = ref(null);
const howRef = ref(null);
const pricingRef = ref(null);
const finalCtaRef = ref(null);
const stepRefs = ref([]);


// ── Chart bars ──
const bars = [45, 65, 40, 80, 55, 90, 70, 85, 60, 95, 75, 88];

// ── Stock items ──
const stockItems = [
  { name: 'Papier A4', pct: 15, qty: '3u', color: '#ef4444' },
  { name: 'Stylos', pct: 60, qty: '45u', color: '#4A6FD4' },
  { name: 'Cartouches', pct: 40, qty: '12u', color: '#f59e0b' },
  { name: 'Classeurs', pct: 80, qty: '24u', color: '#3b82f6' },
];

// ── Stats ──
const stats = [
  { value: 'Facturation', label: 'Devis, factures, avoirs et reçus' },
  { value: 'Stock', label: 'Mouvements, alertes et entrepôts' },
  { value: 'Clients', label: 'Historique et suivi centralisés' },
  { value: 'Rapports', label: 'Indicateurs et exports utiles' },
];

// ── Steps ──
const steps = [
  {
    title: 'Créez votre compte',
    desc: 'Inscrivez-vous en 30 secondes. Renseignez le nom de votre entreprise et c\'est parti.',
    color: 'step-green',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>',
  },
  {
    title: 'Configurez votre catalogue',
    desc: 'Ajoutez vos produits, services, clients et fournisseurs. Import CSV disponible.',
    color: 'step-blue',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>',
  },
  {
    title: 'Émettez vos premières factures',
    desc: 'Créez un devis, convertissez-le en facture et envoyez le PDF à votre client.',
    color: 'step-violet',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15a2.25 2.25 0 012.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/>',
  },
  {
    title: 'Analysez et optimisez',
    desc: 'Consultez vos tableaux de bord, identifiez vos meilleurs produits, suivez vos flux.',
    color: 'step-amber',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>',
  },
];

// ── Pricing ──
const pricingPlans = [
  {
    slug: 'free',
    name: 'Découverte',
    priceLabel: '0',
    desc: 'Pour démarrer simplement.',
    features: ['Facturation de base', 'Gestion des produits', 'Gestion des clients', 'Support par email'],
    quotas: '1 utilisateur · 10 produits · 5 factures / mois · 1 entrepôt',
    cta: 'Démarrer gratuitement',
    ctaLink: '/register',
    note: '',
    featured: false,
  },
  {
    slug: 'starter',
    name: 'Simple',
    priceLabel: '',
    desc: 'Pour les entreprises en croissance.',
    features: ['Tout le plan Découverte', 'Transferts de stock', 'Bons de livraison', 'Devis'],
    quotas: '10 utilisateurs · 100 produits · 50 factures / mois · 2 entrepôts',
    cta: 'Essayer 14 jours',
    ctaLink: '/register',
    note: '',
    featured: true,
  },
  {
    slug: 'pro',
    name: 'Pro',
    priceLabel: '',
    desc: 'Pour les entreprises établies à fort volume.',
    features: ['Tout le plan Simple', 'Multi-entrepôts', 'Support prioritaire'],
    quotas: '20 utilisateurs · produits illimités · factures illimitées · 5 entrepôts',
    cta: 'Essayer 14 jours',
    ctaLink: '/register',
    note: '',
    featured: false,
  },
  {
    slug: 'enterprise',
    name: 'Entreprise',
    priceLabel: '',
    desc: 'Pour les grandes organisations.',
    features: ['Tout le plan Pro', 'Accompagnement dédié'],
    quotas: 'Utilisateurs, produits, factures et entrepôts illimités',
    cta: 'Essayer 14 jours',
    ctaLink: '/register',
    note: '',
    featured: false,
  },
];

const billingCycle = ref('monthly');
const apiPlansBySlug = ref({});
const pricingPlansLoading = ref(true);
const pricingError = ref('');

function formatQuotaValue(v) {
  return Number(v) === -1 ? 'illimités' : String(v);
}
function formatQuotas(quotas) {
  if (!quotas || typeof quotas !== 'object') return '';
  const users = formatQuotaValue(quotas.max_users);
  const products = formatQuotaValue(quotas.max_products);
  const invoices = formatQuotaValue(quotas.max_invoices);
  const warehouses = formatQuotaValue(quotas.max_warehouses);
  const invLabel = Number(quotas.max_invoices) === -1 ? 'factures illimitées' : `${invoices} factures / mois`;
  const prodLabel = Number(quotas.max_products) === -1 ? 'produits illimités' : `${products} produits`;
  const usersLabel = Number(quotas.max_users) === -1 ? 'Utilisateurs illimités' : `${users} utilisateurs`;
  const whLabel = Number(quotas.max_warehouses) === -1 ? 'entrepôts illimités' : `${warehouses} entrepôt${Number(warehouses) > 1 ? 's' : ''}`;
  return `${usersLabel} · ${prodLabel} · ${invLabel} · ${whLabel}`;
}

// Affiche les plans (source: API), avec fallback local si l'API échoue.
const displayPlans = computed(() =>
  pricingPlans.map((plan) => {
    const api = apiPlansBySlug.value[plan.slug];
    const merged = api ? {
      ...plan,
      name: api.name || plan.name,
      desc: api.description || plan.desc,
      features: Array.isArray(api.features) && api.features.length ? api.features : plan.features,
      quotas: api.quotas ? formatQuotas(api.quotas) : plan.quotas,
    } : plan;

    const raw = api?.price_xof;
    const price = typeof raw === 'number' ? raw : null;
    const annual = billingCycle.value === 'annual';

    return {
      ...merged,
      price: price ?? 0,
      priceLabel: price === null
        ? (merged.priceLabel || 'Sur demande')
        : price === 0
          ? '0'
          : new Intl.NumberFormat('fr-FR')
            .format(annual ? price * 10 : price)
            .replace(/\s/g, ' '),
      oldPriceLabel: price && price > 0 && annual
        ? new Intl.NumberFormat('fr-FR').format(price * 12).replace(/\s/g, ' ')
        : '',
      periodLabel: price && price > 0 ? (annual ? '/ an' : '/ mois') : '',
    };
  })
);

async function fetchPricingPlans() {
  pricingPlansLoading.value = true;
  pricingError.value = '';

  try {
    const { data } = await axios.get('/subscriptions/plans');
    const plans = data.data;

    if (!Array.isArray(plans)) {
      throw new Error('Réponse invalide lors du chargement des tarifs');
    }

    apiPlansBySlug.value = Object.fromEntries(
      plans.map((plan) => [plan.slug, plan])
    );
  } catch (error) {
    console.error('Erreur de chargement des tarifs', error);
    pricingError.value = 'Impossible de charger les tarifs. Veuillez réessayer.';
  } finally {
    pricingPlansLoading.value = false;
  }
}

const pricingExtras = [
  {
    title: 'Support 7j/7',
    desc: 'Assistance par chat WhatsApp ou par email — réponse sous 4h.',
    color: 'step-blue',
    links: [
      { label: 'Chat WhatsApp', href: 'https://wa.me/22394147375?text=Bonjour%2C%20j%27ai%20besoin%20d%27aide%20concernant%20Gestio%20CORPORATE.' },
      { label: 'Envoyer un email', href: 'mailto:contact@gestio.app' },
    ],
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/>',
  },
  {
    title: 'Données sécurisées',
    desc: 'Sauvegardes automatiques et isolation totale entre chaque entreprise.',
    color: 'step-violet',
    icon: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>',
  },
];
// ── Scroll helper ──
function scrollTo(id) {
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
}

// ── Intersection Observer ──
let observers = [];
function observe(el, delay = 0) {
  if (!el) return;
  el.style.opacity = '0';
  el.style.transform = 'translateY(32px)';
  el.style.transition = `opacity 0.7s cubic-bezier(0.16,1,0.3,1) ${delay}ms, transform 0.7s cubic-bezier(0.16,1,0.3,1) ${delay}ms`;
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.style.opacity = '1';
        e.target.style.transform = 'none';
        obs.unobserve(e.target);
      }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
  obs.observe(el);
  observers.push(obs);
}

onMounted(() => {
  fetchPricingPlans();

  // Scroll listener
  const onScroll = () => { scrolled.value = window.scrollY > 20; };
  window.addEventListener('scroll', onScroll, { passive: true });

  // Hero entrance animations (delay chain)
  [heroBadge.value, heroH1.value, heroSub.value, heroCtas.value, heroTrust.value, mockupRef.value].forEach((el, i) => {
    if (!el) return;
    el.style.opacity = '0';
    el.style.transform = 'translateY(28px)';
    el.style.transition = `opacity 0.8s cubic-bezier(0.16,1,0.3,1) ${200 + i * 120}ms, transform 0.8s cubic-bezier(0.16,1,0.3,1) ${200 + i * 120}ms`;
    requestAnimationFrame(() => requestAnimationFrame(() => {
      if (el) { el.style.opacity = '1'; el.style.transform = 'none'; }
    }));
  });

  // Scroll-triggered sections
  [statsBarRef.value, featuresRef.value, howRef.value, pricingRef.value, finalCtaRef.value].forEach((el, i) => observe(el, i * 60));

  // Store scroll handler for cleanup
  observers.push({ disconnect: () => window.removeEventListener('scroll', onScroll) });
});

onUnmounted(() => observers.forEach(o => o.disconnect()));
</script>

<style scoped>
/* ── Google Font ── */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');

/* ── Root / tokens ── */
.landing-root {
  --bg: #fafafa;
  --bg2: #ffffff;
  --border: rgba(0,0,0,0.07);
  --text: #0f0f0f;
  --text2: #4b5563;
  --text3: #9ca3af;
  --primary: #4A6FD4;
  --primary-h: #3b5fc4;
  --primary-glow: rgba(74,111,212,0.25);
  --primary-light: rgba(74,111,212,0.08);
  --card-bg: rgba(255,255,255,0.85);
  --card-border: rgba(0,0,0,0.07);
  --nav-bg: rgba(250,250,250,0.75);
  --shadow-card: 0 1px 3px rgba(0,0,0,0.06), 0 4px 16px rgba(0,0,0,0.04);
  --shadow-lg: 0 20px 60px rgba(0,0,0,0.1), 0 4px 16px rgba(0,0,0,0.05);
  --shadow-glow: 0 0 80px rgba(74,111,212,0.15);
  font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
  background: var(--bg);
  color: var(--text);
  overflow-x: hidden;
  min-height: 100vh;
  min-height: 100dvh;
}

.landing-root.dark {
  --bg: #0a0a0a;
  --bg2: #111111;
  --border: rgba(255,255,255,0.07);
  --text: #f0f0f0;
  --text2: #9ca3af;
  --text3: #4b5563;
  --primary: #6b8fe0;
  --primary-h: #8aa4ea;
  --primary-glow: rgba(74,111,212,0.3);
  --primary-light: rgba(74,111,212,0.1);
  --card-bg: rgba(17,17,17,0.9);
  --card-border: rgba(255,255,255,0.07);
  --nav-bg: rgba(10,10,10,0.8);
  --shadow-card: 0 1px 3px rgba(0,0,0,0.3), 0 4px 16px rgba(0,0,0,0.2);
  --shadow-lg: 0 20px 60px rgba(0,0,0,0.5), 0 4px 16px rgba(0,0,0,0.3);
  --shadow-glow: 0 0 100px rgba(74,111,212,0.2);
}

/* ── Mesh Background ── */

/* ── Nav ── */
.nav {
  position: fixed; top: 0; left: 0; right: 0; z-index: 100;
  background: transparent;
  transition: background 0.4s, backdrop-filter 0.4s, border-color 0.4s, box-shadow 0.4s;
  border-bottom: 1px solid transparent;
}
.nav-scrolled {
  background: var(--nav-bg);
  backdrop-filter: blur(20px) saturate(180%);
  border-bottom-color: var(--border);
  box-shadow: 0 1px 0 var(--border), 0 4px 16px rgba(0,0,0,0.04);
}
.nav-inner {
  max-width: 1200px; margin: 0 auto;
  padding: 0 24px; height: 64px;
  display: flex; align-items: center; gap: 32px;
}
.nav-logo {
  display: flex; align-items: center; gap: 10px;
  text-decoration: none; flex-shrink: 0;
}
.nav-logo-icon {
  width: 34px; height: 34px; border-radius: 9px;
  background: #4A6FD4;
  display: flex; align-items: center; justify-content: center;
  color: white; flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(74,111,212,0.2);
}
.nav-logo-icon svg { width: 18px; height: 18px; }
.nav-logo-text {
  font-size: 14px; font-weight: 700; letter-spacing: -0.02em;
  color: var(--text);
}
.nav-links {
  display: flex; gap: 4px; margin-left: auto;
}
.nav-link {
  padding: 6px 14px; border-radius: 8px; font-size: 14px;
  font-weight: 500; color: var(--text2); text-decoration: none;
  transition: color 0.2s, background 0.2s;
}
.nav-link:hover { color: var(--text); background: var(--primary-light); }
.nav-actions { display: flex; align-items: center; gap: 8px; }
.landing-theme-toggle { display: flex; align-items: center; }
.landing-theme-toggle :deep(.landing-theme-trigger) {
  width: 36px; height: 36px; padding: 0; border-radius: 8px; border: 1px solid var(--border);
  background: var(--card-bg); cursor: pointer; color: var(--text2);
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0; transition: all 0.2s;
}
.landing-theme-toggle :deep(.landing-theme-trigger svg) { width: 16px; height: 16px; }
.landing-theme-toggle :deep(.landing-theme-trigger:hover) { color: var(--text); border-color: var(--primary); }
.nav-login {
  padding: 7px 16px; font-size: 14px; font-weight: 500; border-radius: 8px;
  text-decoration: none; color: var(--text2); transition: color 0.2s;
}
.nav-login:hover { color: var(--text); }
.nav-hamburger {
  display: none; flex-direction: column; gap: 5px; padding: 6px;
  background: none; border: none; cursor: pointer; margin-left: auto;
}
.nav-hamburger span { display: block; width: 22px; height: 2px; border-radius: 2px; background: var(--text); transition: all 0.3s; }
.mobile-menu { display: none; }

/* ── Buttons ── */
.btn-primary {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 10px 20px; border-radius: 10px; font-size: 14px; font-weight: 600;
  background: #4A6FD4;
  color: white; text-decoration: none; border: none; cursor: pointer;
  box-shadow: 0 4px 14px rgba(74,111,212,0.25);
  transition: all 0.25s cubic-bezier(0.16,1,0.3,1);
  white-space: nowrap;
}
.btn-primary svg { width: 16px; height: 16px; flex-shrink: 0; }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(74,111,212,0.4); background: var(--primary); }
.btn-primary:active { transform: translateY(0); }
.btn-xl { padding: 14px 28px; font-size: 15px; border-radius: 12px; }
.btn-ghost {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 10px 20px; border-radius: 10px; font-size: 14px; font-weight: 500;
  background: var(--card-bg); color: var(--text); text-decoration: none;
  border: 1px solid var(--border);
  transition: all 0.25s; white-space: nowrap;
}
.btn-ghost svg { width: 16px; height: 16px; }
.btn-ghost:hover { border-color: var(--primary); color: var(--primary); background: var(--primary-light); transform: translateY(-1px); }
.btn-ghost.btn-xl { padding: 14px 28px; font-size: 15px; border-radius: 12px; }

/* ── Hero ── */
.hero {
  position: relative; z-index: 10;
  padding: 140px 24px 80px;
  text-align: center;
}
.hero-inner { max-width: 1000px; margin: 0 auto; }
.hero-badge {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 6px 14px 6px 10px; border-radius: 100px;
  background: var(--primary-light); border: 1px solid rgba(74,111,212,0.15);
  font-size: 13px; font-weight: 600; color: var(--primary);
  margin-bottom: 32px;
}
.badge-dot {
  width: 7px; height: 7px; border-radius: 50%;
  background: var(--primary); box-shadow: 0 0 8px var(--primary-glow);
  animation: none;
}
@keyframes pulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.6; transform: scale(1.3); }
}
.hero-h1 {
  font-size: clamp(42px, 7vw, 80px); font-weight: 700; line-height: 1.05;
  letter-spacing: -0.04em; margin: 0 0 24px; color: var(--text);
  display: flex; flex-direction: column;
}
.hero-line { display: block; }
.hero-accent { color: var(--primary); }
.hero-sub {
  font-size: clamp(16px, 2vw, 19px); color: var(--text2); max-width: 540px;
  margin: 0 auto 36px; line-height: 1.65; font-weight: 400;
}
.hero-ctas { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-bottom: 32px; }
.hero-cta-main {  }
50% { box-shadow: 0 4px 40px rgba(5,150,105,0.6), 0 0 60px rgba(74,111,212,0.15); }

/* Trust */
.hero-trust { display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 64px; }
.trust-avatars { display: flex; }
.trust-av {
  width: 32px; height: 32px; border-radius: 50%; border: 2px solid var(--bg);
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700; color: white;
  margin-left: -8px;
}
.trust-av:first-child { margin-left: 0; }
.trust-text { font-size: 13px; color: var(--text2); }
.trust-text strong { color: var(--text); }

/* ── Dashboard Mockup ── */
.mockup-wrap {
  position: relative; max-width: 880px; margin: 0 auto;
}
.mockup-glow {
  position: absolute; inset: -60px;
  background: transparent;
  z-index: 0; pointer-events: none;
  
}
to { opacity: 1; transform: scale(1.05); }
.mockup-browser {
  position: relative; z-index: 1; border-radius: 16px; overflow: hidden;
  border: 1px solid var(--card-border);
  box-shadow: var(--shadow-lg), 0 0 0 1px var(--border);
  background: var(--bg2);
  
}
66% { transform: translateY(-4px) rotate(-0.1deg); }

/* Browser bar */
.browser-bar {
  display: flex; align-items: center; gap: 12px; padding: 10px 16px;
  background: var(--bg); border-bottom: 1px solid var(--border);
}
.dot { width: 12px; height: 12px; border-radius: 50%; display: block; }
.dot-red { background: #ff5f57; }
.dot-yellow { background: #ffbd2e; }
.dot-green { background: #28ca41; }
.browser-url {
  flex: 1; max-width: 320px; height: 24px; border-radius: 6px;
  background: var(--card-bg); border: 1px solid var(--border);
  display: flex; align-items: center; gap: 6px; padding: 0 10px;
  margin: 0 auto;
}
.url-lock { width: 10px; height: 10px; color: var(--primary); }
.browser-url span { font-size: 11px; color: var(--text3); }

/* Dashboard layout */
.dash-content { display: flex; min-height: 340px; }
.dash-sidebar {
  width: 56px; background: var(--bg); border-right: 1px solid var(--border);
  padding: 12px 8px; display: flex; flex-direction: column; gap: 8px; align-items: center;
  flex-shrink: 0;
}
.ds-logo { width: 32px; height: 32px; border-radius: 8px; background:#4A6FD4; margin-bottom: 8px; }
.ds-nav-item { width: 32px; height: 7px; border-radius: 4px; background: var(--border); }
.ds-nav-item.active { background: var(--primary); }
.ds-spacer { flex: 1; }
.ds-avatar { width: 28px; height: 28px; border-radius: 50%; background: #6366f1; }

.dash-main { flex: 1; padding: 14px; display: flex; flex-direction: column; gap: 12px; overflow: hidden; }
.dash-topbar { display: flex; justify-content: space-between; align-items: center; }
.dt-title { width: 140px; height: 10px; border-radius: 5px; background: var(--border); }
.dt-actions { display: flex; gap: 8px; align-items: center; }
.dt-btn { width: 60px; height: 24px; border-radius: 6px; background:#4A6FD4; }
.dt-avatar { width: 24px; height: 24px; border-radius: 50%; background:#f59e0b; }

/* KPI cards */
.kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.kpi-card {
  border-radius: 10px; padding: 10px; border: 1px solid var(--border);
  display: flex; gap: 8px; align-items: flex-start;
  background: var(--card-bg);
}
.kpi-icon { width: 24px; height: 24px; border-radius: 6px; flex-shrink: 0; }
.kpi-green .kpi-icon { background: rgba(5,150,105,0.15); }
.kpi-blue .kpi-icon { background: rgba(59,130,246,0.15); }
.kpi-amber .kpi-icon { background: rgba(245,158,11,0.15); }
.kpi-violet .kpi-icon { background: rgba(139,92,246,0.15); }
.kpi-data { min-width: 0; }
.kpi-value { font-size: 13px; font-weight: 700; color: var(--text); letter-spacing: -0.02em; }
.kpi-label { font-size: 9px; color: var(--text3); margin-top: 1px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.kpi-trend { font-size: 9px; font-weight: 600; margin-top: 3px; }
.kpi-trend.up { color: #4A6FD4; }
.kpi-trend.down { color: #ef4444; }

/* Chart */
.chart-area { flex: 1; border-radius: 10px; border: 1px solid var(--border); padding: 10px; background: var(--card-bg); }
.chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.chart-title-bar { width: 100px; height: 8px; border-radius: 4px; background: var(--border); }
.chart-filters { display: flex; gap: 4px; }
.cf-pill { padding: 2px 7px; border-radius: 4px; font-size: 9px; font-weight: 600; color: var(--text3); background: var(--bg); border: 1px solid var(--border); }
.cf-pill.active { background: var(--primary); color: white; border-color: var(--primary); }
.chart-bars { display: flex; align-items: flex-end; gap: 4px; height: 80px; }
.bar-wrap { flex: 1; display: flex; align-items: flex-end; height: 100%; }
.bar {
  width: 100%; border-radius: 4px 4px 0 0;
  background: #4A6FD4;
  transition: height 1s cubic-bezier(0.16,1,0.3,1);
  min-height: 4px;
}

/* Floating cards */
.float-card {
  position: absolute; border-radius: 14px; padding: 12px 16px;
  background: var(--card-bg); border: 1px solid var(--card-border);
  box-shadow: var(--shadow-card); backdrop-filter: blur(20px);
  display: flex; align-items: center; gap: 12px;
  z-index: 10;
}
.fc-invoice { bottom: -20px; left: -40px;  }
.fc-alert { top: 40px; right: -30px;  }
.fc-stats { bottom: 60px; right: -30px;  flex-direction: column; align-items: flex-start; }



.fc-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.fc-icon svg { width: 16px; height: 16px; }
.fc-icon-green { background: rgba(74,111,212,0.12); color: #4A6FD4; }
.fc-icon-amber { background: rgba(245,158,11,0.12); color: #d97706; }
.fc-title { font-size: 12px; font-weight: 700; color: var(--text); }
.fc-sub { font-size: 11px; color: var(--text3); margin-top: 1px; white-space: nowrap; }
.fc-stats-label { font-size: 10px; color: var(--text3); font-weight: 500; }
.fc-stats-value { font-size: 16px; font-weight: 700; color: var(--text); letter-spacing: -0.03em; }
.fc-stats-value span { font-size: 11px; font-weight: 600; color: var(--text3); }
.fc-sparkline { width: 80px; height: 30px; color: #4A6FD4; margin-top: 4px; }
.fc-sparkline svg { width: 100%; height: 100%; }

/* ── Stats Bar ── */
.stats-bar { position: relative; z-index: 10; padding: 40px 24px; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); background: var(--card-bg); }
.stats-inner { max-width: 1000px; margin: 0 auto; display: flex; justify-content: space-around; flex-wrap: wrap; gap: 24px; }
.stat-item { display: flex; flex-direction: column; align-items: center; gap: 4px; }
.stat-num { font-size: clamp(28px,4vw,44px); font-weight: 700; letter-spacing: -0.04em; color: var(--primary); }
.stat-label { font-size: 13px; color: var(--text2); font-weight: 500; text-align: center; }

/* ── Section base ── */
.section { position: relative; z-index: 10; padding: 100px 24px; }
.section-inner { max-width: 1100px; margin: 0 auto; }
.section-label { display: inline-flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: var(--primary); margin-bottom: 16px; }
.section-label::before { content:''; display: block; width: 20px; height: 2px; background: var(--primary); border-radius: 2px; }
.section-title { font-size: clamp(28px, 4vw, 44px); font-weight: 700; letter-spacing: -0.03em; color: var(--text); margin-bottom: 16px; line-height: 1.15; }
.section-title em { font-style: normal; background: #4A6FD4; -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
.section-sub { font-size: 17px; color: var(--text2); max-width: 520px; line-height: 1.65; margin-bottom: 64px; }

/* ── Bento Grid ── */
.bento-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  grid-template-rows: auto auto;
  gap: 16px;
}
.bento-card {
  background: var(--card-bg); border: 1px solid var(--card-border);
  border-radius: 20px; padding: 28px;
  transition: all 0.35s cubic-bezier(0.16,1,0.3,1);
  position: relative; overflow: hidden;
}
.bento-card::before {
  content: ''; position: absolute; inset: 0; opacity: 0;
  background: transparent;
  transition: opacity 0.3s; border-radius: inherit;
}
.bento-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-card), 0 20px 40px rgba(74,111,212,0.08); border-color: rgba(74,111,212,0.15); }
.bento-card:hover::before { opacity: 1; }
.bento-large { grid-column: span 2; }
.bento-medium { grid-column: span 1; }
.bento-small { grid-column: span 1; }
.bento-icon-wrap {
  width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
  margin-bottom: 16px; transition: transform 0.3s;
}
.bento-card:hover .bento-icon-wrap { transform: scale(1.1) rotate(-3deg); }
.bento-icon-wrap svg { width: 22px; height: 22px; }
.green { background: rgba(74,111,212,0.1); color: #4A6FD4; }
.blue { background: rgba(59,130,246,0.1); color: #3b82f6; }
.violet { background: rgba(139,92,246,0.1); color: #8b5cf6; }
.rose { background: rgba(244,63,94,0.1); color: #f43f5e; }
.amber { background: rgba(245,158,11,0.1); color: #d97706; }
.teal { background: rgba(74,111,212,0.1); color: #4A6FD4; }
.bento-title { font-size: 17px; font-weight: 700; color: var(--text); margin-bottom: 8px; }
.bento-desc { font-size: 14px; color: var(--text2); line-height: 1.6; }

/* Invoice preview in bento */
.invoice-preview { margin-top: 20px; border-radius: 10px; border: 1px solid var(--border); overflow: hidden; }
.inv-row { display: flex; gap: 8px; align-items: center; padding: 8px 12px; border-bottom: 1px solid var(--border); }
.inv-row:last-child { border-bottom: none; }
.inv-col { height: 8px; border-radius: 4px; background: var(--border); }
.inv-num { width: 60px; }
.inv-client { flex: 1; }
.inv-amount { width: 70px; }
.inv-badge { width: 52px; height: 18px; border-radius: 6px; }
.badge-green { background: rgba(5,150,105,0.15); }
.badge-amber { background: rgba(245,158,11,0.15); }
.badge-blue { background: rgba(59,130,246,0.15); }

/* Stock meter */
.stock-meter { margin-top: 20px; display: flex; flex-direction: column; gap: 10px; }
.stock-row { display: flex; align-items: center; gap: 8px; }
.stock-name { font-size: 11px; color: var(--text3); width: 68px; flex-shrink: 0; }
.stock-bar-wrap { flex: 1; height: 6px; border-radius: 99px; background: var(--border); overflow: hidden; }
.stock-bar-fill { height: 100%; border-radius: 99px; transition: width 1s cubic-bezier(0.16,1,0.3,1); }
.stock-qty { font-size: 11px; font-weight: 700; color: var(--text); width: 26px; text-align: right; }

/* Mini chart */
.mini-chart { margin-top: 20px; border-radius: 10px; overflow: hidden; }
.mini-chart svg { width: 100%; height: 80px; }

/* ── How it works ── */
.how-section { background: transparent; }
.steps-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; position: relative; }
.step {
  position: relative; text-align: center; padding: 28px 20px;
  background: var(--card-bg); border: 1px solid var(--card-border);
  border-radius: 20px;
  transition: all 0.3s cubic-bezier(0.16,1,0.3,1);
}
.step:hover { transform: translateY(-4px); border-color: var(--primary); box-shadow: 0 20px 40px rgba(74,111,212,0.1); }
.step-num { font-size: 48px; font-weight: 700; color: var(--primary-light); letter-spacing: -0.05em; line-height: 1; margin-bottom: 16px; color: var(--border); }
.step-icon-wrap { width: 52px; height: 52px; border-radius: 14px; margin: 0 auto 16px; display: flex; align-items: center; justify-content: center; }
.step-icon-wrap svg { width: 24px; height: 24px; }
.step-green { background: rgba(74,111,212,0.1); color: #4A6FD4; }
.step-blue { background: rgba(59,130,246,0.1); color: #3b82f6; }
.step-violet { background: rgba(139,92,246,0.1); color: #8b5cf6; }
.step-amber { background: rgba(245,158,11,0.1); color: #d97706; }
.step-title { font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 8px; }
.step-desc { font-size: 13px; color: var(--text2); line-height: 1.6; }
.step-connector {
  display: none; position: absolute; top: 50%; right: -28px;
  width: 28px; height: 2px; background: var(--border);
  transform: translateY(-50%); z-index: 2;
}

/* ── Pricing ── */
.pricing-section { overflow: hidden; }
.pricing-section .section-label { display: flex; width: fit-content; margin-left: auto; margin-right: auto; }
.pricing-section .section-title,
.pricing-section .section-sub { text-align: center; margin-left: auto; margin-right: auto; }
.pricing-bg-blob {
  position: absolute; width: 700px; height: 700px; top: 50%; left: 50%;
  transform: translate(-50%, -50%);
  background: transparent;
  pointer-events: none; z-index: 0;
}
.pricing-toggle {
  display: flex; gap: 8px; justify-content: center; margin-bottom: 32px; position: relative; z-index: 1;
}
.pricing-toggle button {
  padding: 10px 20px; border-radius: 99px; border: 1.5px solid var(--card-border);
  background: var(--card-bg); color: var(--text2); font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s;
  display: inline-flex; align-items: center; gap: 8px;
}
.pricing-toggle button.active { background: var(--primary); color: #fff; border-color: var(--primary); }
.pricing-toggle .save-badge { font-size: 10px; font-weight: 700; background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 99px; }
.pricing-toggle button:not(.active) .save-badge { background: var(--primary-light); color: var(--primary); }
.pricing-grid {
  display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; align-items: stretch;
  position: relative; z-index: 1;
}
.pricing-card {
  background: var(--card-bg); border: 1px solid var(--card-border);
  border-radius: 24px; padding: 30px 26px;
  box-shadow: var(--shadow-md);
  position: relative; overflow: hidden;
  display: flex; flex-direction: column;
  transition: transform 0.3s, box-shadow 0.3s, border-color 0.3s;
}
.pricing-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-lg); }
.pricing-card--featured {
  border: 1.5px solid var(--primary);
  box-shadow: 0 0 0 4px var(--primary-light), var(--shadow-lg);
}
.pricing-card--featured:hover { border-color: var(--primary); }
.pricing-card::after {
  content: ''; position: absolute; inset: 0; z-index: 0;
  background: transparent;
  border-radius: inherit; pointer-events: none; opacity: 0; transition: opacity 0.3s;
}
.pricing-card--featured::after { opacity: 1; }
.pricing-badge-slot {
  min-height: 28px;
  margin-bottom: 18px;
  display: flex;
  align-items: flex-start;
}
.pricing-badge {
  display: inline-flex; align-self: flex-start; font-size: 11px; font-weight: 700;
  background:#4A6FD4; color: white;
  padding: 4px 12px; border-radius: 99px;
  position: relative; z-index: 1;
}
.pricing-badge--free { background: var(--card-bg); color: var(--text2); border: 1px solid var(--card-border); }
.pricing-header { margin-bottom: 20px; position: relative; z-index: 1; }
.pricing-name { font-size: 19px; font-weight: 700; color: var(--text); margin-bottom: 10px; }
.pricing-amount { display: flex; align-items: baseline; gap: 6px; margin-bottom: 4px; flex-wrap: nowrap; white-space: nowrap; }
.pricing-currency { font-size: 13px; font-weight: 700; color: var(--text2); white-space: nowrap; flex-shrink: 0; }
.pricing-old-price { font-size: 13px; font-weight: 600; color: var(--text3); text-decoration: line-through; margin-right: 2px; white-space: nowrap; }
.pricing-price { font-size: 32px; font-weight: 700; letter-spacing: -0.04em; color: var(--text); line-height: 1.1; white-space: nowrap; }
.pricing-period { font-size: 13px; color: var(--text3); white-space: nowrap; flex-shrink: 0; }
.pricing-sub-desc { font-size: 13px; color: var(--text2); line-height: 1.55; min-height: 40px; }
.pricing-features { list-style: none; padding: 0; margin: 0 0 22px; display: flex; flex-direction: column; gap: 9px; position: relative; z-index: 1; flex: 1; }
.pricing-features li { display: flex; align-items: flex-start; gap: 8px; font-size: 13px; color: var(--text); line-height: 1.45; }
.pricing-features svg { width: 16px; height: 16px; color: var(--primary); flex-shrink: 0; margin-top: 1px; }
.pricing-features .pricing-quota {
  margin-top: 4px; padding-top: 10px; border-top: 1px dashed var(--card-border);
  display: block; font-size: 12px; font-weight: 600; color: var(--text2); line-height: 1.6;
}
.pricing-cta { width: 100%; justify-content: center; position: relative; z-index: 1; margin-top: auto; font-size: 13.5px; }
.pricing-cta--ghost { background: transparent; color: var(--primary); border: 1.5px solid var(--primary); box-shadow: none; }
.pricing-cta--ghost:hover { background: var(--primary-light); }
.pricing-note { font-size: 12px; color: var(--text2); text-align: center; margin-top: 10px; position: relative; z-index: 1; min-height: 1.2em; }
.pricing-extras {
  display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;
  margin-top: 32px; position: relative; z-index: 1;
}
.extra-item { display: flex; gap: 14px; align-items: flex-start; padding: 18px; border-radius: 16px; background: var(--card-bg); border: 1px solid var(--card-border); transition: all 0.3s; }
.extra-item:hover { border-color: var(--primary); transform: translateY(-2px); }
.extra-icon-wrap { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.extra-icon-wrap svg { width: 20px; height: 20px; }
.extra-title { font-size: 14px; font-weight: 700; color: var(--text); margin-bottom: 4px; }
.extra-desc { font-size: 13px; color: var(--text2); line-height: 1.5; }
.extra-links { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.extra-link { display: inline-flex; align-items: center; padding: 6px 14px; border-radius: 99px; background: var(--primary-light); color: var(--primary); font-size: 12px; font-weight: 700; text-decoration: none; transition: all 0.2s; border: 1px solid rgba(74,111,212,0.15); }
.extra-link:hover { background: var(--primary); color: #fff; }

/* ── Final CTA ── */
.final-cta-section {
  position: relative; z-index: 10; padding: 100px 24px;
  background: var(--bg2);
  border-top: 1px solid var(--border); border-bottom: 1px solid var(--border);
  text-align: center;
}
.final-cta-inner { max-width: 700px; margin: 0 auto; }
.final-cta-badge {
  display: inline-block; font-size: 12px; font-weight: 700; letter-spacing: 0.08em;
  text-transform: uppercase; color: var(--primary); margin-bottom: 24px;
  background: var(--primary-light); padding: 6px 16px; border-radius: 99px;
  border: 1px solid rgba(74,111,212,0.15);
}
.final-cta-title { font-size: clamp(32px,5vw,56px); font-weight: 700; letter-spacing: -0.04em; color: var(--text); margin-bottom: 16px; line-height: 1.1; }
.final-cta-title .hero-accent-inline { color: var(--primary); }
.final-cta-sub { font-size: 17px; color: var(--text2); margin-bottom: 36px; line-height: 1.6; }
.final-cta-buttons { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }

/* ── Footer ── */
.landing-footer { position: relative; z-index: 10; background: var(--bg2); border-top: 1px solid var(--border); padding: 56px 24px 0; }
.footer-inner { max-width: 1100px; margin: 0 auto; display: grid; grid-template-columns: 1fr auto; gap: 48px; padding-bottom: 40px; }
.footer-brand { max-width: 320px; }
.footer-logo { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.footer-tagline { font-size: 14px; color: var(--text2); line-height: 1.6; }
.footer-contact { margin-top: 18px; display: flex; flex-direction: column; gap: 10px; }
.footer-contact-link {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
  color: var(--text2);
  text-decoration: none;
  transition: color 0.2s;
}
.footer-contact-link:hover { color: var(--primary); }
.footer-contact-link svg { width: 18px; height: 18px; flex: none; }
.footer-muted { font-size: 14px; color: var(--text2); }
.footer-links { display: flex; gap: 48px; flex-wrap: wrap; }
.footer-col { display: flex; flex-direction: column; gap: 10px; }
.footer-col-title { font-size: 13px; font-weight: 700; color: var(--text); margin-bottom: 4px; }
.footer-col a { font-size: 14px; color: var(--text2); text-decoration: none; transition: color 0.2s; }
.footer-col a:hover { color: var(--primary); }
.footer-bottom {
  border-top: 1px solid var(--border); padding: 20px 0;
  max-width: 1100px; margin: 0 auto;
  display: flex; justify-content: space-between; align-items: center;
  font-size: 13px; color: var(--text3);
}
.footer-trust { display: flex; gap: 16px; }

/* ── Responsive ── */
@media (max-width: 1024px) {
  .bento-grid { grid-template-columns: repeat(2, 1fr); }
  .bento-large { grid-column: span 2; }
  .bento-small { grid-column: span 1; }
  .steps-grid { grid-template-columns: repeat(2, 1fr); }
  .pricing-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .footer-inner { grid-template-columns: 1fr; gap: 32px; }
  .float-card { display: none; }
}

@media (max-width: 768px) {
  .nav-links { display: none; }
  .nav-actions { display: none; }
  .nav-hamburger { display: flex; }
  .nav-inner { padding: 0 16px; height: 60px; gap: 12px; }
  .mobile-menu {
    display: flex; flex-direction: column; gap: 4px;
    padding: 12px 16px calc(16px + env(safe-area-inset-bottom)); background: var(--nav-bg);
    backdrop-filter: blur(20px); border-bottom: 1px solid var(--border);
    max-height: 0; overflow: hidden; transition: max-height 0.4s cubic-bezier(0.16,1,0.3,1);
  }
  .mobile-menu.mobile-open { max-height: calc(100dvh - 60px); overflow-y: auto; }
  .mobile-link { padding: 10px 12px; border-radius: 8px; font-size: 15px; font-weight: 500; color: var(--text2); text-decoration: none; }
  .mobile-link:hover { background: var(--primary-light); color: var(--primary); }
  .mobile-theme {
    display: flex; flex-direction: column; gap: 8px;
    margin: 6px 0; padding: 12px; border-radius: 12px;
    background: var(--card-bg); border: 1px solid var(--border);
  }
  .mobile-theme-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; color: var(--text3); }
  .mobile-theme-options { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
  .mobile-theme-option {
    padding: 9px 6px; border-radius: 8px; border: 1px solid var(--border);
    background: transparent; color: var(--text2); font-size: 12px; font-weight: 700;
    cursor: pointer; transition: all 0.2s;
  }
  .mobile-theme-option:hover { color: var(--text); border-color: var(--primary); }
  .mobile-theme-option.active { background: var(--primary-light); border-color: var(--primary); color: var(--primary); }
  .mobile-actions { display: flex; flex-direction: column; gap: 8px; padding-top: 12px; }
  .hero { padding: 96px 20px 60px; }
  .hero-h1 { font-size: clamp(36px, 10vw, 56px); }
  .hero-sub { font-size: 16px; margin-bottom: 32px; }
  .hero-ctas { margin-bottom: 40px; }
  .hero-trust { flex-wrap: wrap; margin-bottom: 44px; }
  .mockup-browser { border-radius: 14px; }
  .stats-bar { padding: 32px 20px; }
  .stats-inner { gap: 20px 32px; }
  .section { padding: 72px 20px; }
  .section-sub { font-size: 16px; margin-bottom: 40px; }
  .bento-card { padding: 22px; }
  .bento-grid { grid-template-columns: 1fr; }
  .bento-large { grid-column: span 1; }
  .steps-grid { grid-template-columns: 1fr 1fr; }
  .pricing-grid { grid-template-columns: 1fr; }
  .pricing-card { padding: 28px 22px; }
  .pricing-extras { grid-template-columns: 1fr; }
  .final-cta-section { padding: 72px 20px; }
  .landing-footer { padding: 44px 20px 0; }
  .footer-links { flex-wrap: wrap; gap: 32px; }
  .footer-bottom { flex-direction: column; gap: 8px; text-align: center; padding-bottom: env(safe-area-inset-bottom); }
  .kpi-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 480px) {
  .nav-logo-text { font-size: 12px; }
  .steps-grid { grid-template-columns: 1fr; }
  .hero-ctas { flex-direction: column; align-items: stretch; }
  .hero-ctas .btn-xl { width: 100%; justify-content: center; }
  .final-cta-buttons { flex-direction: column; align-items: stretch; }
  .final-cta-buttons .btn-xl { width: 100%; justify-content: center; }
  .kpi-grid { grid-template-columns: repeat(2, 1fr); }
  .pricing-price { font-size: 44px; }
  .extra-item { padding: 16px; }
  .section-title { font-size: 28px; }
  .stats-inner { justify-content: center; }
  .stat-item { min-width: 40%; }
}
</style>
