import React, { useState } from 'react';
import { ScreenName } from '../types';

interface PesquisaScreenProps {
  onNavigate: (screen: ScreenName) => void;
}

export const PesquisaScreen: React.FC<PesquisaScreenProps> = ({ onNavigate }) => {
  const [nota, setNota] = useState<number>(5);
  const [sugestao, setSugestao] = useState<string>('');
  const [msg, setMsg] = useState<string>('');
  const [loading, setLoading] = useState<boolean>(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setMsg('');

    try {
      const res = await fetch('api/pesquisa.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nota, sugestao }),
      });
      const data = await res.json();

      if (data.status === 'sucesso') {
        setMsg(data.mensagem);
        setSugestao('');
      }
    } catch (err) {
      setMsg('Erro ao enviar pesquisa.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div>
      <div className="mobile-greeting">
        <h2 className="mobile-greeting-title">Pesquisa de Satisfação</h2>
        <div className="mobile-greeting-date">RU IFMG · Coordenadoria de Assuntos Estudantis</div>
      </div>

      <div className="card-box" style={{ textAlign: 'center' }}>
        <h3 className="card-box-title">Como foi sua refeição hoje?</h3>
        <p className="card-box-subtitle" style={{ marginBottom: '1.25rem' }}>
          Sua avaliação nos ajuda a manter a excelência no restaurante universitário.
        </p>

        {msg && <div className="alerta alerta-sucesso">{msg}</div>}

        <form onSubmit={handleSubmit}>
          <div className="rating-stars" style={{ margin: '1.5rem 0' }}>
            {[1, 2, 3, 4, 5].map((star) => (
              <button
                type="button"
                key={star}
                className={`star-btn ${nota >= star ? 'active' : ''}`}
                onClick={() => setNota(star)}
              >
                ★
              </button>
            ))}
          </div>

          <div className="form-group" style={{ textAlign: 'left' }}>
            <label className="form-label">Deixe seu comentário ou sugestão</label>
            <textarea
              className="form-control"
              rows={4}
              placeholder="O que você achou do atendimento, qualidade do prato ou ambiente?"
              value={sugestao}
              onChange={(e) => setSugestao(e.target.value)}
            />
          </div>

          <button type="submit" className="btn-primary" disabled={loading}>
            {loading ? 'Enviando...' : 'Enviar Pesquisa ✓'}
          </button>
        </form>
      </div>
    </div>
  );
};
