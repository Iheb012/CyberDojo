import { startStimulusApp } from '@symfony/stimulus-bundle';
<<<<<<< HEAD
import ChessLabController from './controllers/chess_lab_controller.js';

const app = startStimulusApp();
if (!app.router.modulesByIdentifier.has('chess-lab')) {
    app.register('chess-lab', ChessLabController);
}
=======

const app = startStimulusApp();
// register any custom, 3rd party controllers here
// app.register('some_controller_name', SomeImportedController);
>>>>>>> origin/feature/challange
