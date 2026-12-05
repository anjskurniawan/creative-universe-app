# Creative Universe Frontend

Aplikasi memakai Node.js 24 LTS, Next.js 16.5.0 App Router, React 19.3.1, TypeScript 6.0.3, dan Tailwind CSS 4.3.5. Komponen dan aset yang sudah ada dipertahankan. Sumber desain ada di `../ui-ux/`.

| Kebutuhan | Baseline |
| --- | --- |
| Komponen interaktif dan aksesibilitas | Headless UI 2.2.10 dan kontrol HTML native yang sesuai |
| Motion dan lifecycle React | GSAP 3.15.1 dan @gsap/react 2.1.2 |
| 3D dan WebGL | Three.js 0.187.0 dan @types/three 0.187.0 |
| Lint | ESLint 9.39.5 dengan eslint-config-next 16.5.0. Plugin transitif Next masih membutuhkan ESLint 9. |

## Development dan validasi

```sh
npm ci --strict-peer-deps
npm run dev
npm run lint
npm run typecheck
npm audit
npm run build
```

`npm run build` menghasilkan HTML, aset, dan data statis di `out/`. Gunakan server berkas statis untuk memeriksa path langsung seperti `/admin/dashboard/agents/kanban/`. Node.js dipakai saat development dan build. Untuk produksi, unggah hasil export. Kebutuhan autentikasi dan pemrosesan server berada di Laravel. Rute frontend dinamis harus mempunyai daftar path yang diketahui saat build. Referensi [Next.js static exports](https://nextjs.org/docs/app/guides/static-exports).

## Komponen dan motion

Gunakan Headless UI untuk primitive interaktif seperti dialog, menu, dan listbox. Gunakan Tailwind dan CSS statis untuk layout, tipografi, desain responsif, dan keadaan visual. Kendalikan motion melalui TypeScript dengan GSAP, termasuk transisi antarkeadaan. Hindari keyframes, animation, dan transition CSS serta utilitas Tailwind yang memicunya.

Impor GSAP dan `@gsap/react` pada komponen yang menggunakan motion, beri scope pada `useGSAP`, bersihkan tween dan listener, dan hormati `prefers-reduced-motion` termasuk ketika preferensinya berubah. Muat Three.js hanya pada pengalaman 3D. Saat komponen dilepas, hentikan loop render dan lepaskan renderer, geometri, material, tekstur, serta listener. Baseline memasang Three.js untuk penggunaan yang relevan.

Konfigurasi publik boleh masuk ke build statis. Simpan kredensial, kunci, dan URL rahasia di lingkungan server Laravel.
