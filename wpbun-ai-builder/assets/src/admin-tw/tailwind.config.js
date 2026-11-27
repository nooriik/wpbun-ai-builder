/*
 * Tailwind for the plugin's light wp-admin screens (Settings, Templates, SEO, Popups, Submissions, Add-ons, MCP,
 * Overview, About, the approve screen). Built by wordpress/tools/build-admin-tw.mjs with the WPBun app's own
 * Tailwind 3 (the outer checkout's node_modules) into assets/build/admin-tw.css.
 *
 * - The markup uses the same class strings as the app's Components/UI/Detail/*; the theme below is the app's
 *   tailwind.config.js extensions, copied.
 * - important: '.wbs' puts every utility under the screens' wrapper, so nothing reaches the rest of wp-admin.
 *   A utility therefore works on the wrapper's children, not on the element that carries .wbs itself.
 * - No preflight: wp-admin keeps its own base styles; base.css resets what the utilities need inside .wbs.
 * - Plain on purpose: no require, nothing read from the environment.
 */
export default {
	content: {
		relative: true,
		files: [
			'../../../includes/admin/**/*.php',
			'../../../includes/settings/**/*.php',
			'../../../includes/mcp/**/*.php',
			'../../../includes/contact-form/**/*.php',
			'../../../includes/transfer/**/*.php',
			'../../../includes/popups/**/*.php',
			'../../../includes/support/class-wpbun-ai-builder-ui.php',
			'../../../includes/support/class-wpbun-ai-builder-ui-notice.php',
			'../../../includes/support/class-wpbun-ai-builder-ui-shell.php',
			'../../../includes/wizard/views/notice.php',
			'../ui/*.js',
			'../admin/*.js',
			'../settings/*.js',
			'../transfer/*.js',
			'../mcp/*.js',
			'../popups-screen/*.js',
			'../messages-screen/*.js',
			'../history-screen/*.js',
			'../../../includes/history/**/*.php',
			// WPBun AI Builder Pro's screens (Templates, Add-ons, the Connection tab, the strip) load this same sheet,
			// so their markup and scripts are read too while Pro sits next to the free plugin in this repository.
			'../../../../wpbun-ai-builder-pro/includes/admin/**/*.php',
			'../../../../wpbun-ai-builder-pro/includes/settings/**/*.php',
			'../../../../wpbun-ai-builder-pro/includes/mcp/**/*.php',
			'../../../../wpbun-ai-builder-pro/includes/addons/**/*.php',
			'../../../../wpbun-ai-builder-pro/includes/templates/**/*.php',
			'../../../../wpbun-ai-builder-pro/assets/src/settings-pro/*.js',
			'../../../../wpbun-ai-builder-pro/assets/src/templates/*.js',
			'../../../../wpbun-ai-builder-pro/assets/src/addons/*.js',
		],
	},
	important: '.wbs',
	corePlugins: {
		preflight: false,
	},
	theme: {
		extend: {
			// The owner's AIOSEO-like pattern: body text 15 px (the app's 14).
			fontSize: {
				sm: [ '15px', '22px' ],
			},
			ringColor: {
				DEFAULT: '#E7F4FF',
			},
			boxShadow: {
				popover: '0 4px 12px rgba(0, 0, 0, 0.08)',
				dialog: '0 16px 48px rgba(0, 0, 0, 0.16)',
			},
			colors: {
				canvas: '#F3F4F6',
				brand: { DEFAULT: '#0057A5', hover: '#004A8C', active: '#003F78', soft: '#3D8BD9', tint: '#E7F4FF', 'tint-hover': '#D0E9FF' },
				ink: { DEFAULT: '#111827', secondary: '#6b7280', tertiary: '#9ca3af', canvas: '#4b5563' },
				line: { DEFAULT: '#e5e7eb', strong: '#d1d5db', field: '#d4d4d8' },
				hover: { DEFAULT: '#f9fafb', pressed: '#F3F4F6' },
				tone: {
					success: '#15803D',
					warning: '#B45309',
					danger: '#B91C1C',
					info: '#0057A5',
					neutral: '#4B5563',
					'success-tint': '#f0fdf4',
					'warning-tint': '#fffbeb',
					'danger-tint': '#fef2f2',
					'info-tint': '#eff6ff',
					'success-text': '#166534',
					'warning-text': '#92400e',
					'danger-text': '#991b1b',
					'info-text': '#1e40af',
				},
			},
			letterSpacing: {
				title: '-0.006em',
				heading: '-0.01em',
				label: '0.04em',
			},
			fontFamily: {
				sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif', '"Apple Color Emoji"', '"Segoe UI Emoji"', '"Segoe UI Symbol"', '"Noto Color Emoji"'],
				inter: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
			},
			animation: {
				fadeIn: 'fadeIn 0.15s ease-out',
				fadeOut: 'fadeOut 0.15s ease-out',
			},
			keyframes: {
				fadeIn: {
					'0%': { opacity: 0, transform: 'translateY(-10px)' },
					'100%': { opacity: 1, transform: 'translateY(0)' },
				},
				fadeOut: {
					'0%': { opacity: 1, transform: 'translateY(0)' },
					'100%': { opacity: 0, transform: 'translateY(-10px)' },
				},
			},
		},
	},
	plugins: [],
};
