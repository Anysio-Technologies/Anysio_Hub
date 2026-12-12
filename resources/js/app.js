import './bootstrap';
import Alpine from 'alpinejs';
import { focusFormErrors, focusInvalidForm } from './form-validation';
import { passkeyLogin, passkeyManager } from './passkeys';
import { compressPhoto } from './photo-compression';
import { initializePhotoUploads } from './photo-upload-inputs';

window.compressPhoto = compressPhoto;
initializePhotoUploads();

window.formValidation = { focusFormErrors, focusInvalidForm };

Alpine.data('passkeyLogin', passkeyLogin);
Alpine.data('passkeyManager', passkeyManager);

window.Alpine = Alpine;
Alpine.start();
