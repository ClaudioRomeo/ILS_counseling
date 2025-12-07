/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  env: {
    PAGINA_FINALE: process.env.PAGINA_FINALE
  }
};

export default nextConfig;
