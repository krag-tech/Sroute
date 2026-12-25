import { defineConfig } from 'astro/config';
import starlight from '@astrojs/starlight';

export default defineConfig({
  site: 'https://sroute.krag.lk',
  trailingSlash: 'always',
  // Addresses from version 1 of these docs.
  redirects: { '/controllers/': '/docs/routes/', '/middleware/': '/docs/guards/', '/named-routes/': '/docs/routes/', '/full-example/': '/docs/convert-a-page/' },
  integrations: [
    starlight({
      title: 'Sroute',
      description: 'Tidy an old PHP site one page at a time.',
      favicon: '/favicon.svg',
      customCss: ['./src/styles/docs.css'],
      disable404Route: false,
      social: [{ icon: 'github', label: 'GitHub', href: 'https://github.com/krag-tech/Sroute' }],
      editLink: { baseUrl: 'https://github.com/krag-tech/Sroute/edit/master/docs/' },
      head: [
        { tag: 'meta', attrs: { property: 'og:image', content: 'https://sroute.krag.lk/share.jpg' } },
        { tag: 'meta', attrs: { name: 'twitter:image', content: 'https://sroute.krag.lk/share.jpg' } },
      ],
      sidebar: [
        { label: 'Start', items: ['docs', 'docs/install', 'docs/convert-a-page', 'docs/scan'] },
        { label: 'Building pages', items: ['docs/routes', 'docs/pages', 'docs/templates', 'docs/forms', 'docs/database', 'docs/guards'] },
        { label: 'Going further', items: ['docs/separate-frontend', 'docs/settings', 'docs/servers', 'docs/security'] },
        { label: 'Look up', items: ['docs/reference', 'docs/upgrade'] },
      ],
    }),
  ],
  vite: { server: { fs: { allow: ['..'] } } },
});
