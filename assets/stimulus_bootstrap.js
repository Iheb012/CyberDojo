import { startStimulusApp } from '@symfony/stimulus-bundle';
import ChessLabController from './controllers/chess_lab_controller.js';

const app = startStimulusApp();
if (!app.router.modulesByIdentifier.has('chess-lab')) {
    app.register('chess-lab', ChessLabController);
}
