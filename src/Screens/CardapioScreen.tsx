import React, { useState } from 'react';
import { Cardapio } from '../types';

interface CardapioScreenProps {
  cardapio: Cardapio | null;
  dataHoraAtual: string;
}

export const CardapioScreen: React.FC<CardapioScreenProps> = ({ cardapio, dataHoraAtual }) => {
  const [refeicao, setRefeicao] = useState<'almoco' | 'jantar'>('almoco');
  const [rating, setRating] = useState<number>(5);
  const [sugestao, setSugestao] = useState<string>('');
  const [msgAval, setMsgAval] = useState<string>('');
  const [submitting, setSubmitting] = useState<boolean>(false);

  const menu = cardapio || {
    prato_principal: 'Frango Grelhado ao Molho de Ervas',
    opcao_vegetariana: 'Berinjela Grelhada com Tahine',
    guarnicao: 'Batata Assada com Alecrim',
    salada: 'Alface, Tomate e Cenoura Ralada',
    sobremesa: 'Mousse de Maracujá',
    suco: 'Laranja',
  };

  const handleRatingSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setMsgAval('');

    try {
      const res = await fetch('api/avaliar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nota: rating, sugestao }),
      });
      const data = await res.json();
      if (data.status === 'sucesso') {
        setMsgAval('Obrigado pela sua avaliação!');
        setSugestao('');
      } else {
        setMsgAval(data.mensagem || 'Erro ao enviar avaliação.');
      }
    } catch (err) {
      setMsgAval('Erro ao conectar com o servidor.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div>
      <div className="mobile-greeting">
        <h2 className="mobile-greeting-title">Cardápio do Dia</h2>
        <div className="mobile-greeting-date">{dataHoraAtual}</div>
      </div>

      {/* Refeicao Toggle */}
      <div className="meal-toggle-bar">
        <button
          className={`tab-btn ${refeicao === 'almoco' ? 'active' : ''}`}
          onClick={() => setRefeicao('almoco')}
        >
          ☀️ Almoço · 11h–13h30
        </button>
        <button
          className={`tab-btn ${refeicao === 'jantar' ? 'active' : ''}`}
          onClick={() => setRefeicao('jantar')}
        >
          🌙 Jantar · 17h30–19h30
        </button>
      </div>

      {/* Menu Table Card */}
      <div className="card-box">
        <div className="menu-item-row">
          <span className="menu-item-label">Prato Principal</span>
          <span className="menu-item-value">{menu.prato_principal}</span>
        </div>

        <div className="menu-item-row">
          <span className="menu-item-label">Opção Vegetariana / Vegan</span>
          <span className="menu-item-value">{menu.opcao_vegetariana}</span>
        </div>

        <div className="menu-item-row">
          <span className="menu-item-label">Guarnição</span>
          <span className="menu-item-value">{menu.guarnicao}</span>
        </div>

        <div className="menu-item-row">
          <span className="menu-item-label">Saladas</span>
          <span className="menu-item-value">{menu.salada}</span>
        </div>

        <div className="menu-item-row">
          <span className="menu-item-label">Sobremesa</span>
          <span className="menu-item-value">{menu.sobremesa}</span>
        </div>

        <div className="menu-item-row">
          <span className="menu-item-label">Suco do Dia</span>
          <span className="menu-item-value">{menu.suco}</span>
        </div>
      </div>

      {/* Avaliação Card */}
      <div className="card-box" style={{ textAlign: 'center' }}>
        <h3 className="card-box-title">Avalie a Refeição de Hoje</h3>
        <div className="card-box-subtitle">Sua opinião melhora a qualidade do RU IFMG</div>

        {msgAval && <div className="alerta alerta-sucesso" style={{ marginTop: '0.75rem' }}>{msgAval}</div>}

        <form onSubmit={handleRatingSubmit}>
          <div className="rating-stars">
            {[1, 2, 3, 4, 5].map((star) => (
              <button
                type="button"
                key={star}
                className={`star-btn ${rating >= star ? 'active' : ''}`}
                onClick={() => setRating(star)}
              >
                ★
              </button>
            ))}
          </div>

          <div className="form-group" style={{ textAlign: 'left' }}>
            <input
              type="text"
              className="form-control"
              placeholder="Sugestões ou elogios sobre o cardápio (opcional)..."
              value={sugestao}
              onChange={(e) => setSugestao(e.target.value)}
            />
          </div>

          <button type="submit" className="btn-primary" disabled={submitting}>
            {submitting ? 'Enviando...' : 'Enviar Avaliação ✓'}
          </button>
        </form>
      </div>
    </div>
  );
};
