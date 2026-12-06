import Alpine from 'alpinejs';
import { registerBukuAnggota } from './buku-anggota';

window.Alpine = Alpine;
registerBukuAnggota(Alpine);

Alpine.start();
