const ThemeStyles = ({ theme = {} }) => {
  const {
    primaryColor = '#eb6e1b',
    secondaryColor = '#111827',
    buttonColor = primaryColor,
    buttonHoverColor = '#111827',
    buttonTextColor = '#ffffff',
    badgeColor = '#ef4444',
    headerBackground = '#ffffff',
    headerTextColor = '#111827',
    menubarBackground = headerBackground,
    menubarTextColor = headerTextColor,
    topbarBackground = '#111111',
    topbarTextColor = '#fafafa',
    footerBackground = '#050505',
    footerTextColor = '#ffffff',
    bodyBackground = '#ffffff',
    cardBackground = '#ffffff',
    textColor = '#111827',
    fontHeading = 'Poppins',
    fontBody = 'Inter',
    breadcrumbMode = 'image',
    breadcrumbImage = null,
    breadcrumbBgColor = '#ffffff',
    breadcrumbOverlayOpacity = 60,
    breadcrumbTextColor = '#111827',
  } = theme;

  const uniqueFonts = [...new Set([fontHeading, fontBody].filter(Boolean))];
  const googleFontQuery = uniqueFonts
    .map((f) => `family=${encodeURIComponent(f)}:wght@400;500;600;700`)
    .join('&');
  const googleFontHref = uniqueFonts.length
    ? `https://fonts.googleapis.com/css2?${googleFontQuery}&display=swap`
    : null;

  const overlayAlpha =
    breadcrumbMode === 'color'
      ? 1
      : Math.max(0, Math.min(0.95, Number(breadcrumbOverlayOpacity ?? 60) / 100));

  const breadcrumbCustomRule =
    breadcrumbMode === 'color'
      ? `.breadcrumb-banner { background-image: none !important; background-color: ${breadcrumbBgColor} !important; }`
      : breadcrumbImage
      ? `.breadcrumb-banner { background-image: url("${breadcrumbImage}") !important; }`
      : '';

  const css = `
    :root {
      --color-primary: ${primaryColor};
      --color-secondary: ${secondaryColor};
      --color-button: ${buttonColor};
      --color-button-hover: ${buttonHoverColor};
      --color-button-text: ${buttonTextColor};
      --color-badge: ${badgeColor};
      --color-header-bg: ${headerBackground};
      --color-header-text: ${headerTextColor};
      --color-menubar-bg: ${menubarBackground};
      --color-menubar-text: ${menubarTextColor};
      --color-topbar-bg: ${topbarBackground};
      --color-topbar-text: ${topbarTextColor};
      --color-footer-bg: ${footerBackground};
      --color-footer-text: ${footerTextColor};
      --color-body-bg: ${bodyBackground};
      --color-card-bg: ${cardBackground};
      --color-text: ${textColor};
      --breadcrumb-bg-color: ${breadcrumbBgColor};
      --breadcrumb-overlay-opacity: ${overlayAlpha};
      --breadcrumb-text-color: ${breadcrumbTextColor};
      --font-heading: '${fontHeading}', sans-serif;
      --font-body: '${fontBody}', sans-serif;
      --font-poppins: '${fontBody}', sans-serif;
      --font-inter: '${fontBody}', sans-serif;
    }
    ${breadcrumbCustomRule}
    body, .font-poppins, .font-sans, .font-inter {
      font-family: var(--font-body) !important;
    }
    body {
      background-color: var(--color-body-bg);
      color: var(--color-text);
    }
    h1, h2, h3, h4, h5, h6 {
      font-family: var(--font-heading) !important;
    }
    /* Global Button Hover Colour from Theme & Colours (#15) */
    button[class*="bg-[var(--color-button)]"]:hover,
    a[class*="bg-[var(--color-button)]"]:hover,
    .btn-theme:hover {
      background-color: var(--color-button-hover) !important;
    }
  `;

  return (
    <>
      {googleFontHref && <link rel="stylesheet" href={googleFontHref} />}
      <style dangerouslySetInnerHTML={{ __html: css }} />
    </>
  );
};

export default ThemeStyles;
