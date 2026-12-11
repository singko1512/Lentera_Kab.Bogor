(() => {
    const providers = {
        'gmail.com': { name: 'Gmail', domain: 'google.com' },
        'googlemail.com': { name: 'Gmail', domain: 'google.com' },
        'outlook.com': { name: 'Outlook', domain: 'outlook.com' },
        'hotmail.com': { name: 'Outlook', domain: 'outlook.com' },
        'hotmail.co.id': { name: 'Outlook', domain: 'outlook.com' },
        'live.com': { name: 'Outlook', domain: 'outlook.com' },
        'live.co.uk': { name: 'Outlook', domain: 'outlook.com' },
        'msn.com': { name: 'Outlook', domain: 'outlook.com' },
        'yahoo.com': { name: 'Yahoo Mail', domain: 'yahoo.com' },
        'yahoo.co.id': { name: 'Yahoo Mail', domain: 'yahoo.com' },
        'icloud.com': { name: 'iCloud Mail', domain: 'icloud.com' },
        'me.com': { name: 'iCloud Mail', domain: 'icloud.com' },
        'mac.com': { name: 'iCloud Mail', domain: 'icloud.com' },
        'proton.me': { name: 'Proton Mail', domain: 'proton.me' },
        'protonmail.com': { name: 'Proton Mail', domain: 'proton.me' },
        'zoho.com': { name: 'Zoho Mail', domain: 'zoho.com' },
        'yandex.com': { name: 'Yandex Mail', domain: 'yandex.com' },
        'yandex.ru': { name: 'Yandex Mail', domain: 'yandex.com' },
        'aol.com': { name: 'AOL Mail', domain: 'aol.com' },
        'gmx.com': { name: 'GMX Mail', domain: 'gmx.com' },
        'fastmail.com': { name: 'Fastmail', domain: 'fastmail.com' },
        'hey.com': { name: 'HEY', domain: 'hey.com' },
    };

    const companyLogos = {
        'indocement.co.id': 'https://www.indocement.co.id/assets/img/logo.png',
        'nittoh.co.id': 'https://www.nittoh.co.id/img/nittohlogo.png',
        'perfettivanmelle.com': 'https://www.perfettivanmelle.com/assets/images/site_objects/sitelogo.png',
        'ptsamick.com': 'http://www.ptsamick.com/images/main/logo.jpg',
        'muzamal.id': 'https://muzamal.id/wp-content/uploads/2026/03/muzamal_horizontal@2x.png',
        'nassau.co.kr': 'https://nassau.co.kr/images/logo.png',
        'naturacity.co.id': 'https://naturacity.co.id/wp-content/themes/serpongnaturatbk/assets/img/tbk-logo.png',
        'sgp-ei.com': 'https://sgp-ei.com/images/logo21.png',
        'ptsla.id': 'https://ptsla.id/images/brand/sla-logo-full.png',
        'suntak.co.id': 'https://suntak.co.id/assets/images/credit/9d069-d5a56-sti-removebg-preview.png',
        'semasi.com': 'https://semasi.com/wp-content/uploads/2020/02/logo-semasi-putih.png',
        'indokordsa.com': 'https://www.indokordsa.com/Content/Images/Logo%20Indo%20Kordsa%20(M).png',
        'tombacco.co.id': 'https://tombacco.co.id/wp-content/uploads/2023/11/TB-Logo-600x211.png',
        'nexco.id': 'https://nexco.id/wp-content/uploads/2026/03/pengeras-beton-ibc-tank-aditif-obat-cor-penguat-concrete-adminxtures-aspal-cold-mix-dingin-cat-marka-jalan-roadline-construction-chemical-pt-nexco-indonesia-banten-indonesia-logo-nexco-putih.png',
        'daehanglobal.com': 'https://www.daehanglobal.com/img/dhg-lockup.webp',
        'sentrasbox.com': 'https://sentrasbox.com/wp-content/uploads/2018/12/Sentras-Box-Logo-1-4.png',
        'fujibolt.co.jp': 'https://www.fujibolt.co.jp/id/img/common/logo_en.jpg',
        'simone.co.kr': 'http://www.simone.co.kr/eng/_Img/Layout/hw_logo.png',
        'ja.jpf.go.jp': 'https://ja.jpf.go.jp/lib/img/logo.png',
    };

    const faviconUrl = (domain) => {
        const url = new URL('https://www.google.com/s2/favicons');
        url.searchParams.set('domain', domain);
        url.searchParams.set('sz', '64');
        return url.toString();
    };

    document.querySelectorAll('.profile-form input[name="email"], .profile-completion-form input[name="email"]').forEach((input) => {
        const control = document.createElement('span');
        control.className = 'email-domain-control';
        input.parentNode.insertBefore(control, input);
        control.appendChild(input);

        const badge = document.createElement('span');
        badge.className = 'email-domain-badge';
        badge.hidden = true;
        badge.setAttribute('role', 'status');
        badge.setAttribute('aria-live', 'polite');

        const logo = document.createElement('img');
        logo.className = 'email-domain-logo';
        logo.alt = '';
        logo.hidden = true;

        const mark = document.createElement('span');
        mark.className = 'email-domain-mark';
        mark.textContent = '@';
        mark.hidden = true;

        const name = document.createElement('span');
        name.className = 'email-domain-name';
        badge.append(logo, mark, name);
        control.appendChild(badge);

        let fallbackIconUrl = '';
        let loadingFallbackIcon = false;
        logo.addEventListener('error', () => {
            if (!loadingFallbackIcon && fallbackIconUrl) {
                loadingFallbackIcon = true;
                logo.src = fallbackIconUrl;
                return;
            }
            logo.hidden = true;
            mark.hidden = false;
        });

        const updateBadge = () => {
            const email = input.value.trim();
            const atIndex = email.lastIndexOf('@');
            let domain = atIndex >= 0 ? email.slice(atIndex + 1).toLowerCase().replace(/^www\./, '') : '';
            if (!/^[a-z0-9.-]+\.[a-z]{2,}$/.test(domain)) {
                badge.hidden = true;
                logo.removeAttribute('src');
                return;
            }

            const provider = providers[domain];
            name.textContent = provider ? provider.name : domain;
            const companyLogo = companyLogos[domain];
            if (companyLogo) {
                logo.dataset.companyLogo = domain;
            } else {
                delete logo.dataset.companyLogo;
            }
            logo.hidden = false;
            mark.hidden = true;
            fallbackIconUrl = faviconUrl(domain);
            const primaryLogoUrl = companyLogo || faviconUrl(provider ? provider.domain : domain);
            loadingFallbackIcon = primaryLogoUrl === fallbackIconUrl;
            logo.src = primaryLogoUrl;
            badge.hidden = false;
        };

        input.addEventListener('input', updateBadge);
        updateBadge();
    });
})();
