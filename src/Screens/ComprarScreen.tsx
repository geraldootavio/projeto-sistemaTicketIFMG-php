import React, { useState } from 'react';

interface ComprarScreenProps {
  onCompraSucesso: (novoSaldo: number, ticketsAtivos: number) => void;
}

export const ComprarScreen: React.FC<ComprarScreenProps> = ({ onCompraSucesso }) => {
  const [qty, setQty] = useState<number>(1);
  const [payMethod, setPayMethod] = useState<'pix' | 'card'>('pix');
  const [loading, setLoading] = useState<boolean>(false);
  const [msg, setMsg] = useState<string>('');
  const [erro, setErro] = useState<string>('');

  const valorTotal = (qty * 5.0).toFixed(2).replace('.', ',');

  const handleComprar = async () => {
    setLoading(true);
    setMsg('');
    setErro('');

    try {
      const res = await fetch('api/comprar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ qtd_tickets: qty }),
      });
      const data = await res.json();

      if (data.status === 'sucesso') {
        setMsg(data.mensagem);
        onCompraSucesso(data.novo_saldo, data.tickets_ativos);
      } else {
        setErro(data.mensagem || 'Erro ao processar compra.');
      }
    } catch (err) {
      setErro('Erro de comunicação com o servidor.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div>
      <div className="mobile-greeting">
        <h2 className="mobile-greeting-title">Comprar Ticket Alimentação</h2>
        <div className="mobile-greeting-date">Valor unitário: R$ 5,00 por refeição subsidiada</div>
      </div>

      {msg && <div className="alerta alerta-sucesso">{msg}</div>}
      {erro && <div className="alerta alerta-erro">{erro}</div>}

      {/* Stepper Card */}
      <div className="card-box">
        <h3 className="card-box-title" style={{ textAlign: 'center' }}>Selecione a Quantidade</h3>

        <div className="stepper-box">
          <button
            className="stepper-btn"
            onClick={() => qty > 1 && setQty(qty - 1)}
          >
            -
          </button>
          <div className="stepper-val">{qty}</div>
          <button className="stepper-btn" onClick={() => setQty(qty + 1)}>
            +
          </button>
        </div>

        <div style={{ textAlign: 'center', marginBottom: '1.25rem' }}>
          <span style={{ fontSize: '0.85rem', color: 'var(--text-muted)' }}>
            {qty} {qty === 1 ? 'ticket' : 'tickets'} ={' '}
          </span>
          <span style={{ fontSize: '1.3rem', fontWeight: 800, color: 'var(--accent-green-light)' }}>
            R$ {valorTotal}
          </span>
        </div>

        {/* Quick Selection Pills */}
        <div style={{ display: 'flex', gap: '0.5rem', justifyContent: 'center', marginBottom: '0.5rem' }}>
          {[1, 2, 5, 10].map((num) => (
            <button
              key={num}
              onClick={() => setQty(num)}
              className="tab-btn"
              style={{
                background: qty === num ? 'var(--accent-green)' : 'rgba(52,211,153,0.1)',
                color: qty === num ? '#04140d' : 'var(--text-main)',
                flex: 'unset',
                padding: '0.4rem 1rem',
              }}
            >
              +{num}
            </button>
          ))}
        </div>
      </div>

      {/* Payment Method Selector */}
      <div className="card-box">
        <h3 className="card-box-title" style={{ marginBottom: '1rem' }}>Forma de Pagamento</h3>

        <div style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem', marginBottom: '1.25rem' }}>
          <div
            onClick={() => setPayMethod('pix')}
            style={{
              display: 'flex',
              alignItems: 'center',
              justify: 'space-between',
              padding: '0.85rem 1rem',
              borderRadius: 'var(--radius-md)',
              border: `1px solid ${payMethod === 'pix' ? 'var(--accent-green)' : 'var(--border-color)'}`,
              background: payMethod === 'pix' ? 'rgba(52,211,153,0.15)' : 'transparent',
              cursor: 'pointer',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem' }}>
              <span style={{ fontSize: '1.2rem' }}>⚡</span>
              <div>
                <div style={{ fontWeight: 700, color: '#ffffff', fontSize: '0.9rem' }}>PIX Instantâneo</div>
                <div style={{ fontSize: '0.75rem', color: 'var(--text-muted)' }}>Aprovação e créditos na hora</div>
              </div>
            </div>
            {payMethod === 'pix' && <span style={{ color: 'var(--accent-green-light)', fontWeight: 800 }}>✓</span>}
          </div>

          <div
            onClick={() => setPayMethod('card')}
            style={{
              display: 'flex',
              alignItems: 'center',
              justify: 'space-between',
              padding: '0.85rem 1rem',
              borderRadius: 'var(--radius-md)',
              border: `1px solid ${payMethod === 'card' ? 'var(--accent-green)' : 'var(--border-color)'}`,
              background: payMethod === 'card' ? 'rgba(52,211,153,0.15)' : 'transparent',
              cursor: 'pointer',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem' }}>
              <span style={{ fontSize: '1.2rem' }}>💳</span>
              <div>
                <div style={{ fontWeight: 700, color: '#ffffff', fontSize: '0.9rem' }}>Cartão de Crédito / Débito</div>
                <div style={{ fontSize: '0.75rem', color: 'var(--text-muted)' }}>Pagamento seguro online</div>
              </div>
            </div>
            {payMethod === 'card' && <span style={{ color: 'var(--accent-green-light)', fontWeight: 800 }}>✓</span>}
          </div>
        </div>

        <button className="btn-primary" onClick={handleComprar} disabled={loading}>
          {loading ? 'Processando Recarga...' : `Confirmar R$ ${valorTotal} e Adicionar Créditos`}
        </button>
      </div>
    </div>
  );
};
