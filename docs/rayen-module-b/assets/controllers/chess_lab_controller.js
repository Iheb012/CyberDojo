import { Controller } from '@hotwired/stimulus';

const PIECE_UNICODE = {
    K: '♔', Q: '♕', R: '♖', B: '♗', N: '♘', P: '♙',
    k: '♚', q: '♛', r: '♜', b: '♝', n: '♞', p: '♟',
};

const FILES = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];

export default class extends Controller {
    static values = {
        startUrl: String,
        moveUrl: String,
        finishUrl: String,
        csrfToken: String,
    };

    static targets = [
        'board',
        'status',
        'gameId',
        'history',
        'resignBtn',
        'newGameBtn',
        'promoModal',
        'resultBox',
        'resultTitle',
        'resultMessage',
        'flagRow',
        'flagValue',
        'copyBtn',
        'engineBadge',
    ];

    connect() {
        this.gameId = null;
        this.fen = null;
        this.turn = 'w';
        this.legalMoves = [];
        this.selected = null;
        this.lastMove = null;
        this.inCheck = false;
        this.gameStatus = 'idle';
        this.busy = false;
        this.pendingPromotion = null;
        this.startNewGame();
    }

    async startNewGame() {
        if (this.busy) return;
        this.busy = true;
        this.selected = null;
        this.lastMove = null;
        this.pendingPromotion = null;
        this.hideResult();
        this.hidePromo();
        this.setStatus('Initialisation de la partie contre l\'IA...');

        try {
            const data = await this.postJson(this.startUrlValue, {});
            this.applyServerState(data);
            this.setStatus('À toi de jouer (Blancs). Bonne chance...');
        } catch (err) {
            this.setStatus(err.message || 'Impossible de démarrer la partie.');
        } finally {
            this.busy = false;
        }
    }

    async onSquareClick(event) {
        if (this.busy || this.gameStatus !== 'playing' || this.turn !== 'w') {
            return;
        }
        const square = event.currentTarget.dataset.square;
        if (!square) return;

        // Si une destination légale depuis la case sélectionnée est cliquée
        if (this.selected) {
            const candidates = this.legalMoves.filter(
                (m) => m.from === this.selected && m.to === square,
            );
            if (candidates.length > 0) {
                if (candidates.some((m) => m.promotion !== null)) {
                    this.pendingPromotion = { from: this.selected, to: square };
                    this.showPromo();
                    return;
                }
                await this.submitPlayerMove(this.selected, square, null);
                return;
            }
        }

        // Sélectionner une pièce blanche qui a au moins un coup légal
        const hasMoves = this.legalMoves.some((m) => m.from === square);
        if (hasMoves) {
            this.selected = this.selected === square ? null : square;
            this.renderBoard();
        } else if (this.selected) {
            this.selected = null;
            this.renderBoard();
        }
    }

    async choosePromotion(event) {
        const promo = event.currentTarget.dataset.promo;
        if (!this.pendingPromotion || !promo) return;
        const { from, to } = this.pendingPromotion;
        this.pendingPromotion = null;
        this.hidePromo();
        await this.submitPlayerMove(from, to, promo);
    }

    cancelPromotion() {
        this.pendingPromotion = null;
        this.hidePromo();
    }

    async submitPlayerMove(from, to, promotion) {
        this.busy = true;
        this.selected = null;
        this.renderBoard();
        this.setStatus('L\'IA Grand Maître calcule sa riposte...');

        try {
            const data = await this.postJson(this.moveUrlValue, {
                gameId: this.gameId,
                from,
                to,
                promotion,
            });
            this.applyServerState(data);
            if (data.aiMove) {
                this.lastMove = { from: data.aiMove.from, to: data.aiMove.to };
            } else if (data.playerMove) {
                this.lastMove = { from: data.playerMove.from, to: data.playerMove.to };
            }
            this.renderBoard();

            if (data.status === 'black_won') {
                this.setStatus('Échec et mat ! L\'IA a gagné.');
                await this.finishGame('LOST');
            } else if (data.status === 'white_won') {
                this.setStatus('Échec et mat ! Incroyable victoire.');
                await this.finishGame('WON');
            } else if (data.status === 'draw') {
                this.setStatus('Partie nulle — L\'IA n\'a pas été vaincue.');
                await this.finishGame('LOST');
            } else if (data.inCheck) {
                this.setStatus('Échec sur ton Roi ! À toi de jouer.');
            } else {
                this.setStatus('À toi de jouer (Blancs).');
            }
        } catch (err) {
            this.setStatus(err.message || 'Erreur lors du coup.');
        } finally {
            this.busy = false;
        }
    }

    async resignGame() {
        if (this.busy || !this.gameId) return;
        this.busy = true;
        this.gameStatus = 'finished';
        this.setStatus('Abandon déclaré — transmission du résultat...');
        try {
            await this.finishGame('LOST');
        } finally {
            this.busy = false;
        }
    }

    async finishGame(resultValue) {
        try {
            const data = await this.postJson(this.finishUrlValue, {
                gameId: String(this.gameId),
                result: resultValue,
            });
            this.gameStatus = 'finished';
            this.renderFinishOutcome(data);
        } catch (err) {
            this.setStatus(err.message || 'Erreur lors de la validation du résultat.');
        }
    }

    renderFinishOutcome(data) {
        if (!this.hasResultBoxTarget) return;

        this.resultBoxTarget.hidden = false;
        this.resultBoxTarget.classList.remove('is-won', 'is-lost');

        if (data.result === 'WON' && data.flag) {
            this.resultBoxTarget.classList.add('is-won');
            this.resultTitleTarget.textContent = 'WON — Victoire détectée !';
            this.resultMessageTarget.textContent = data.message || 'Victoire validée.';
            this.flagValueTarget.textContent = data.flag;
            this.flagRowTarget.hidden = false;
            this.setStatus('Résultat : WON — Flag déverrouillé !');
        } else {
            this.resultBoxTarget.classList.add('is-lost');
            this.resultTitleTarget.textContent = 'LOST — Défaite face à l\'IA';
            this.resultMessageTarget.textContent = data.message || 'L\'IA reste invaincue.';
            this.flagRowTarget.hidden = true;
            this.flagValueTarget.textContent = '';
            this.setStatus('Résultat transmis : LOST.');
        }
    }

    async copyFlag() {
        const text = this.flagValueTarget.textContent.trim();
        if (!text) return;
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const input = document.createElement('input');
            input.value = text;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            input.remove();
        }
        const original = this.copyBtnTarget.textContent;
        this.copyBtnTarget.textContent = 'Copié !';
        setTimeout(() => {
            this.copyBtnTarget.textContent = original;
        }, 1600);
    }

    applyServerState(data) {
        this.gameId = data.gameId;
        this.fen = data.fen;
        this.turn = data.turn;
        this.legalMoves = data.legalMoves || [];
        this.inCheck = Boolean(data.inCheck);
        this.gameStatus = data.status || 'playing';

        if (this.hasGameIdTarget) {
            this.gameIdTarget.textContent = `#${this.gameId}`;
        }
        if (this.hasEngineBadgeTarget && data.engine) {
            this.engineBadgeTarget.textContent = data.engine === 'stockfish-uci'
                ? 'Moteur : Stockfish UCI'
                : 'Moteur : Alpha-Beta GM';
        }
        this.renderHistory(data.history || []);
        this.renderBoard();
    }

    renderHistory(moves) {
        if (!this.hasHistoryTarget) return;
        if (moves.length === 0) {
            this.historyTarget.innerHTML = '<li class="cd-subtitle">Aucun coup joué pour le moment.</li>';
            return;
        }
        const rows = [];
        for (let i = 0; i < moves.length; i += 2) {
            const moveNo = Math.floor(i / 2) + 1;
            const white = this.escapeHtml(moves[i] || '');
            const black = this.escapeHtml(moves[i + 1] || '');
            rows.push(`<li><span class="cd-mono cd-chess-num">${moveNo}.</span> <span>${white}</span> <span>${black}</span></li>`);
        }
        this.historyTarget.innerHTML = rows.join('');
    }

    renderBoard() {
        if (!this.fen || !this.hasBoardTarget) return;
        const board = this.parseFenBoard(this.fen);
        const targets = new Set();
        const captureTargets = new Set();

        if (this.selected) {
            for (const m of this.legalMoves) {
                if (m.from === this.selected) {
                    targets.add(m.to);
                    const [tr, tc] = this.algebraicToRC(m.to);
                    if (board[tr][tc] !== null) {
                        captureTargets.add(m.to);
                    }
                }
            }
        }

        let html = '';
        for (let r = 0; r < 8; r++) {
            for (let c = 0; c < 8; c++) {
                const sq = FILES[c] + (8 - r);
                const isLight = (r + c) % 2 === 0;
                const piece = board[r][c];
                const isSelected = this.selected === sq;
                const isLast = this.lastMove && (this.lastMove.from === sq || this.lastMove.to === sq);
                const isTarget = targets.has(sq);
                const isCapture = captureTargets.has(sq);
                const isKingChecked = this.inCheck && ((this.turn === 'w' && piece === 'K') || (this.turn === 'b' && piece === 'k'));

                const classes = [
                    'cd-chess-sq',
                    isLight ? 'is-light' : 'is-dark',
                    isSelected ? 'is-selected' : '',
                    isLast ? 'is-last' : '',
                    isTarget ? 'is-target' : '',
                    isCapture ? 'is-capture' : '',
                    isKingChecked ? 'is-check' : '',
                ].filter(Boolean).join(' ');

                const pieceColorClass = piece ? (piece === piece.toUpperCase() ? 'is-white-piece' : 'is-black-piece') : '';
                const symbol = piece ? PIECE_UNICODE[piece] : '';
                const coordRank = c === 0 ? `<span class="cd-chess-coord-r">${8 - r}</span>` : '';
                const coordFile = r === 7 ? `<span class="cd-chess-coord-f">${FILES[c]}</span>` : '';

                html += `<button type="button" class="${classes}" data-square="${sq}" data-action="click->chess-lab#onSquareClick" aria-label="Case ${sq}">`
                    + coordRank
                    + coordFile
                    + (symbol ? `<span class="cd-chess-piece ${pieceColorClass}">${symbol}</span>` : '')
                    + (isTarget && !isCapture ? '<span class="cd-chess-dot"></span>' : '')
                    + '</button>';
            }
        }
        this.boardTarget.innerHTML = html;
    }

    parseFenBoard(fen) {
        const placement = fen.split(' ')[0];
        return placement.split('/').map((rowStr) => {
            const row = [];
            for (const ch of rowStr) {
                if (ch >= '1' && ch <= '8') {
                    for (let k = 0; k < Number(ch); k++) row.push(null);
                } else {
                    row.push(ch);
                }
            }
            return row;
        });
    }

    algebraicToRC(alg) {
        const c = FILES.indexOf(alg[0]);
        const r = 8 - Number(alg[1]);
        return [r, c];
    }

    showPromo() {
        if (this.hasPromoModalTarget) this.promoModalTarget.hidden = false;
    }

    hidePromo() {
        if (this.hasPromoModalTarget) this.promoModalTarget.hidden = true;
    }

    hideResult() {
        if (this.hasResultBoxTarget) {
            this.resultBoxTarget.hidden = true;
            this.resultBoxTarget.classList.remove('is-won', 'is-lost');
        }
    }

    setStatus(msg) {
        if (this.hasStatusTarget) this.statusTarget.textContent = msg;
    }

    escapeHtml(str) {
        return str.replace(/[&<>"']/g, (m) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        }[m]));
    }

    async postJson(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': this.csrfTokenValue,
                'Accept': 'application/json',
            },
            body: JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.error || `Erreur HTTP ${response.status}`);
        }
        return data;
    }
}
