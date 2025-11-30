import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';

// https://astro.build/config
export default defineConfig({
	site: 'https://sroute.krag.lk',
	integrations: [
		starlight({
			title: 'Sroute Docs',
			social: [
				{
					icon: 'github',
					label: 'GitHub',
					href: 'https://github.com/Kenura-R-Gunarathna/Sroute',
				},
			],
			sidebar: [
				{
					label: 'Getting Started',
					items: [
						{ label: 'Introduction', link: '/' },
					],
				},
				{
					label: 'Core Concepts',
					items: [
						{ label: 'Controllers', link: '/controllers' },
						{ label: 'Middleware', link: '/middleware' },
						{ label: 'Named Routes', link: '/named-routes' },
					],
				},
				{
					label: 'Examples',
					items: [
						{ label: 'Full Application', link: '/full-example' },
					],
				},
			],
		}),
	],
});
