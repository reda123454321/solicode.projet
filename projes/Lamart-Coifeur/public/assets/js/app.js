(() => {
  'use strict';

  // Translation dictionaries keep all visible interface text in one place.
  const translations = {
    en: {
      announcement:'A better kind of appointment. A sharper kind of confidence.',backLabel:'Back',menuOpen:'Open navigation',menuClose:'Close navigation',
      navExperience:'The experience',navServices:'Services',navCraft:'Our craft',navCommunity:'Community',bookVisit:'Book a visit',
      heroEyebrow:'THE ART OF THE DETAILS',heroTitle:'Not just a cut.<br><em>A signature.</em>',
      heroLead:'A refined barbershop experience built around precision, character and the confidence that stays with you.',
      heroCta:'Reserve your chair',exploreServices:'Explore services',heroProof:'Thoughtful service. Timeless style. Your moment.',
      sectionExperience:'THE EXPERIENCE',introTitle:'Your time.<br><em>Your ritual.</em>',
      introText:'The best details are never rushed. From the first consultation to the final finish, every visit is considered, personal and shaped around you.',
      discoverApproach:'Discover our approach',valueOneTitle:'Precision',valueOneText:'Clean lines, considered technique and attention to the smallest detail.',
      valueTwoTitle:'Personal style',valueTwoText:'A look that works with your features, your rhythm and your character.',
      valueThreeTitle:'A moment to reset',valueThreeText:'A welcoming space where the experience matters as much as the result.',
      sectionServices:'THE MENU',menuNote:'A considered selection',servicesTitle:'The right cut.<br><em>The right feeling.</em>',
      servicesLead:'Every service begins with a conversation. We take the time to understand the finish you have in mind.',
      serviceOne:'The signature cut',serviceOneDesc:'A tailored haircut, finished with care.',serviceTwo:'Beard shaping',serviceTwoDesc:'Defined contours and a finish that feels like you.',
      serviceThree:'The complete ritual',serviceThreeDesc:'A considered combination of cut and beard care.',
      catalogNote:'Service names, durations and prices will be confirmed with the shop before bookings go live.',
      sectionCraft:'OUR CRAFT',craftEyebrow:'A PERSONAL STANDARD',craftTitle:'Good style is<br><em>never accidental.</em>',
      craftText:'It is the balance between skill and instinct. We believe a great barber understands the shape, listens before the first cut and cares about how you feel when you leave.',
      meetUs:'Make it yours',sectionCommunity:'THE COMMUNITY',communityTag:'More than a fresh cut',
      communityTitle:'Style is shared.<br><em>Inspiration travels.</em>',communityLead:'A place for the looks, the process and the people behind the craft. The community space is being prepared.',
      communityCardOne:'The people.<br>The personality.',communityCardTwo:'Before.<br>After. Always you.',communityCardThree:'Ideas worth<br>passing on.',
      bookingEyebrow:'YOUR NEXT VISIT STARTS HERE',bookingTitle:'Make time for<br><em>yourself.</em>',
      bookingText:'Online appointment booking is part of the experience we\'re building. The booking service will open once the shop schedule and service details are confirmed.',
      bookingStatus:'BOOKING EXPERIENCE IN PREPARATION',contactForVisit:'Enquire about a visit',
      bookingFootnote:'No online payment. Payment is made in cash at the shop.',
      footerTagline:'Style. Élégance. Confiance.',backTop:'Back to top',footerNote:'Made with care. Worn with confidence.'
    },
    fr: {
      announcement:'Un meilleur rendez-vous. Une confiance qui se remarque.',backLabel:'Retour',menuOpen:'Ouvrir le menu',menuClose:'Fermer le menu',navExperience:'L’expérience',navServices:'Prestations',navCraft:'Notre savoir-faire',navCommunity:'Communauté',bookVisit:'Prendre rendez-vous',
      heroEyebrow:'L’ART DU DÉTAIL',heroTitle:'Bien plus qu’une coupe.<br><em>Une signature.</em>',
      heroLead:'Une expérience de coiffure raffinée, fondée sur la précision, le caractère et une confiance qui vous accompagne.',
      heroCta:'Réserver mon fauteuil',exploreServices:'Découvrir les prestations',heroProof:'Un service attentionné. Un style intemporel. Votre moment.',
      sectionExperience:'L’EXPÉRIENCE',introTitle:'Votre temps.<br><em>Votre rituel.</em>',
      introText:'Les beaux détails ne se précipitent jamais. Du premier échange à la finition, chaque visite est pensée, personnelle et adaptée à vous.',
      discoverApproach:'Découvrir notre approche',valueOneTitle:'Précision',valueOneText:'Des lignes nettes, une technique maîtrisée et le souci du détail.',
      valueTwoTitle:'Style personnel',valueTwoText:'Un look adapté à vos traits, votre rythme et votre personnalité.',
      valueThreeTitle:'Un moment pour soi',valueThreeText:'Un espace accueillant où l’expérience compte autant que le résultat.',
      sectionServices:'LA CARTE',menuNote:'Une sélection soignée',servicesTitle:'La bonne coupe.<br><em>La bonne sensation.</em>',
      servicesLead:'Chaque prestation commence par un échange. Nous prenons le temps de comprendre le résultat que vous imaginez.',
      serviceOne:'La coupe signature',serviceOneDesc:'Une coupe personnalisée, réalisée avec soin.',serviceTwo:'Taille de barbe',serviceTwoDesc:'Des contours précis et une finition qui vous ressemble.',
      serviceThree:'Le rituel complet',serviceThreeDesc:'Une combinaison soignée de coupe et de soin de barbe.',
      catalogNote:'Les noms, durées et tarifs seront confirmés avec le salon avant l’ouverture des réservations.',
      sectionCraft:'NOTRE SAVOIR-FAIRE',craftEyebrow:'UNE EXIGENCE PERSONNELLE',craftTitle:'Le style juste<br><em>n’est jamais un hasard.</em>',
      craftText:'C’est l’équilibre entre maîtrise et instinct. Un bon barbier comprend les formes, écoute avant de couper et se soucie de votre ressenti en sortant.',
      meetUs:'Créer votre style',sectionCommunity:'LA COMMUNAUTÉ',communityTag:'Bien plus qu’une coupe',
      communityTitle:'Le style se partage.<br><em>L’inspiration circule.</em>',communityLead:'Un espace dédié aux looks, aux gestes et aux personnes qui font vivre ce métier. Notre communauté se prépare.',
      communityCardOne:'Les personnes.<br>Les personnalités.',communityCardTwo:'Avant.<br>Après. Toujours vous.',communityCardThree:'Des idées à<br>transmettre.',
      bookingEyebrow:'VOTRE PROCHAINE VISITE COMMENCE ICI',bookingTitle:'Prenez du temps<br><em>pour vous.</em>',
      bookingText:'La réservation en ligne fait partie de l’expérience en préparation. Elle ouvrira après confirmation des horaires et des prestations du salon.',
      bookingStatus:'RÉSERVATION EN COURS DE PRÉPARATION',contactForVisit:'Nous contacter',
      bookingFootnote:'Aucun paiement en ligne. Le règlement se fait en espèces au salon.',
      footerTagline:'Style. Élégance. Confiance.',backTop:'Retour en haut',footerNote:'Pensé avec soin. Porté avec confiance.'
    },
    ar: {
      announcement:'موعد أفضل. أناقة وثقة كتبان فالتفاصيل.',backLabel:'رجوع',menuOpen:'فتح القائمة',menuClose:'إغلاق القائمة',navExperience:'التجربة',navServices:'الخدمات',navCraft:'الحرفية ديالنا',navCommunity:'المجتمع',bookVisit:'احجز موعدك',
      heroEyebrow:'فن التفاصيل',heroTitle:'ماشي غير حلاقة.<br><em>إنها بصمتك.</em>',
      heroLead:'تجربة حلاقة راقية مبنية على الدقة والشخصية والثقة اللي كتبقى معاك.',
      heroCta:'احجز بلاصتك',exploreServices:'اكتشف الخدمات',heroProof:'خدمة باهتمام. ستايل خالد. ووقتك الخاص.',
      sectionExperience:'التجربة',introTitle:'وقتك.<br><em>والطقوس ديالك.</em>',
      introText:'أحسن التفاصيل ما كتحتاجش الاستعجال. من أول استشارة حتى اللمسة الأخيرة، كل زيارة كتكون مدروسة وشخصية ومناسبة ليك.',
      discoverApproach:'اكتشف الطريقة ديالنا',valueOneTitle:'الدقة',valueOneText:'خطوط نقية، تقنية متقونة واهتمام بأصغر التفاصيل.',
      valueTwoTitle:'ستايل شخصي',valueTwoText:'لوك مناسب لملامحك، إيقاعك والشخصية ديالك.',
      valueThreeTitle:'لحظة تجدد فيها',valueThreeText:'فضاء مرحّب كتعني فيه التجربة بحال النتيجة.',
      sectionServices:'الخدمات',menuNote:'اختيارات مدروسة',servicesTitle:'الحلاقة المناسبة.<br><em>والإحساس المناسب.</em>',
      servicesLead:'كل خدمة كتبدا بالحوار. كناخدو الوقت باش نفهمو النتيجة اللي باغي توصل ليها.',
      serviceOne:'الحلاقة المميزة',serviceOneDesc:'قصة شعر مناسبة ليك ومتكاملة بعناية.',serviceTwo:'تهذيب اللحية',serviceTwoDesc:'تحديد دقيق ولمسة نهائية كتشبه ليك.',
      serviceThree:'العناية الكاملة',serviceThreeDesc:'تجميعة متوازنة بين قصة الشعر والعناية باللحية.',
      catalogNote:'غادي نأكدو أسماء الخدمات والمدة والأثمنة مع المحل قبل فتح الحجوزات.',
      sectionCraft:'الحرفية ديالنا',craftEyebrow:'معايير شخصية',craftTitle:'الستايل الحقيقي<br><em>ما كيجيش بالصدفة.</em>',
      craftText:'هو التوازن بين المهارة والإحساس. الحلاق المتمكن كيفهم شكل الوجه، كيسمع ليك قبل ما يبدا وكيهتم بالإحساس ديالك ملي تخرج.',
      meetUs:'صايب الستايل ديالك',sectionCommunity:'المجتمع',communityTag:'أكثر من حلاقة جديدة',
      communityTitle:'الستايل كيتشارك.<br><em>والإلهام كيدوز.</em>',communityLead:'فضاء للستايلات، لطريقة الخدمة وللناس اللي ورا هاد الحرفة. كنوجدو فضاء المجتمع.',
      communityCardOne:'الناس.<br>والشخصيات.',communityCardTwo:'قبل.<br>من بعد. ديما نتا.',communityCardThree:'أفكار تستاهل<br>تشاركها.',
      bookingEyebrow:'الزيارة الجاية كتبدا من هنا',bookingTitle:'خصص وقت<br><em>لراسك.</em>',
      bookingText:'الحجز الإلكتروني جزء من التجربة اللي كنوجدو. غادي نفتحوه من بعد ما نأكدو أوقات العمل وتفاصيل الخدمات.',
      bookingStatus:'كنوجدو تجربة الحجز',contactForVisit:'تواصل معنا',
      bookingFootnote:'ما كاينش الأداء عبر الإنترنت. الأداء نقداً داخل المحل.',
      footerTagline:'ستايل · أناقة · ثقة',backTop:'رجوع للفوق',footerNote:'خدمة بعناية. وأناقة بثقة.'
    }
  };

  // Shared document references used by language, navigation and interaction controls.
  const root = document.documentElement;
  const languageButtons = document.querySelectorAll('[data-lang]');
  // Apply the selected language, update page direction and refresh translated labels.
  const setLanguage = (language) => {
    const dictionary = translations[language] || translations.en;
    root.lang = language;
    root.dir = language === 'ar' ? 'rtl' : 'ltr';
    const backControl = document.querySelector('#history-back');
    if (backControl) backControl.setAttribute('aria-label', dictionary.backLabel || 'Back');
    const menuControl = document.querySelector('.menu-toggle');
    if (menuControl) menuControl.setAttribute('aria-label', dictionary.menuOpen || 'Open navigation');
    document.querySelectorAll('[data-i18n]').forEach((element) => {
      const key = element.dataset.i18n;
      if (Object.prototype.hasOwnProperty.call(dictionary, key)) element.innerHTML = dictionary[key];
    });
    languageButtons.forEach((button) => {
      const active = button.dataset.lang === language;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', String(active));
    });
    try { localStorage.setItem('lamarti-language', language); } catch (_) {}
  };

  let savedLanguage = 'en';
  try { savedLanguage = localStorage.getItem('lamarti-language') || 'en'; } catch (_) {}
  setLanguage(savedLanguage);
  languageButtons.forEach((button) => button.addEventListener('click', () => setLanguage(button.dataset.lang)));

  // Keep the Back control synchronized with the browser's actual navigation history.
  const historyBack = document.querySelector('#history-back');
  const syncBackButton = () => {
    historyBack.disabled = window.history.length <= 1;
  };
  historyBack.addEventListener('click', () => {
    if (window.history.length > 1) window.history.back();
  });
  window.addEventListener('pageshow', syncBackButton);
  window.addEventListener('popstate', syncBackButton);
  syncBackButton();

  // Mobile menu: open/close with the button and close after navigation or Escape.
  const menuButton = document.querySelector('.menu-toggle');
  const mobileMenu = document.querySelector('#mobile-menu');
  const closeMenu = () => {
    mobileMenu.hidden = true;
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.setAttribute('aria-label', translations[root.lang]?.menuOpen || 'Open navigation');
  };
  menuButton.addEventListener('click', () => {
    const opening = mobileMenu.hidden;
    mobileMenu.hidden = !opening;
    menuButton.setAttribute('aria-expanded', String(opening));
    menuButton.setAttribute('aria-label', opening ? (translations[root.lang]?.menuClose || 'Close navigation') : (translations[root.lang]?.menuOpen || 'Open navigation'));
  });
  mobileMenu.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeMenu(); });

  // Reveal sections only when they enter the viewport; respect reduced-motion settings.
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver((entries, currentObserver) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          currentObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach((element) => observer.observe(element));
  } else {
    document.querySelectorAll('.reveal').forEach((element) => element.classList.add('is-visible'));
  }

  // Add a subtle pointer tilt only on devices that support precise hover input.
  const tiltCard = document.querySelector('[data-tilt]');
  if (tiltCard && window.matchMedia('(hover:hover) and (pointer:fine)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    tiltCard.addEventListener('pointermove', (event) => {
      const rect = tiltCard.getBoundingClientRect();
      const x = (event.clientX - rect.left) / rect.width - 0.5;
      const y = (event.clientY - rect.top) / rect.height - 0.5;
      tiltCard.style.setProperty('--ry', (x * 5).toFixed(2) + 'deg');
      tiltCard.style.setProperty('--rx', (y * -4).toFixed(2) + 'deg');
    });
    tiltCard.addEventListener('pointerleave', () => {
      tiltCard.style.setProperty('--ry', '0deg');
      tiltCard.style.setProperty('--rx', '0deg');
    });
  }
})();