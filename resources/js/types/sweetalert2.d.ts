// Build tanpa CSS bawaan; gaya diimpor lewat app.css agar bisa ditimpa token kita.
declare module 'sweetalert2/dist/sweetalert2.esm.js' {
    import Swal from 'sweetalert2';

    export default Swal;
}
