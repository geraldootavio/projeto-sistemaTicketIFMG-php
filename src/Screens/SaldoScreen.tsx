import React, { useEffect, useRef } from 'react';
import { ScreenName, Usuario } from '../types';

interface SaldoScreenProps {
  usuario: Usuario | null;
  onNavigate: (screen: ScreenName) => void;
  onRefreshUserData: () => void;
}

declare global {
  interface Window {
    QRCode: any;
  }
}

export const SaldoScreen: React.FC<SaldoScreenProps> = ({
  usuario,
  onNavigate,
  onRefreshUserData,
}) => {
  const qrRef = useRef<HTMLDivElement>(null);

  const saldo = usuario?.saldo ?? 0.0;
  const ticketsAtivos = usuario?.tickets_ativos ?? Math.floor(saldo / 5.0);
  const payloadCatraca = usuario?.payload_catraca || `IFMG-RU-ACCESS:${usuario?.id || 1}:DEMO_TOKEN`;

  useEffect(() => {
    if (qrRef.current) {
      qrRef.current.innerHTML = '';
      if (window.QRCode) {
        new window.QRCode(qrRef.current, {
          text: payloadCatraca,
          width: 190,
          height: 190,
          colorDark: '#04140d',
          colorLight: '#ffffff',
          correctLevel: window.QRCode.CorrectLevel.H,
        });
      } else {
        qrRef.current.innerText = 'Gerando QR Code...';
      }
    }
  }, [payloadCatraca]);

  return (
    <div>
      <div className="mobile-greeting">
        <h2 className="mobile-greeting-title">Meu Saldo & QR Code</h2>
        <div className="mobile-greeting-date">Aproxime o smartphone da catraca do refeitório</div>
      </div>

      {/* Saldo Total Box */}
      <div className="card-box" style={{ textAlign: 'center', padding: '1.5rem' }}>
        <div style={{ fontSize: '0.85rem', color: 'var(--text-muted)' }}>Saldo Disponível em Conta</div>
        <div style={{ fontSize: '2.5rem', fontWeight: 800, color: 'var(--accent-green-light)', margin: '0.25rem 0' }}>
          R$ {saldo.toFixed(2).replace('.', ',')}
        </div>
        <div style={{ fontSize: '0.85rem', color: 'var(--text-main)' }}>
          <strong>{ticketsAtivos}</strong> ticket{ticketsAtivos !== 1 ? 's' : ''} ativo{ticketsAtivos !== 1 ? 's' : ''} pronto{ticketsAtivos !== 1 ? 's' : ''} p/ uso
        </div>
      </div>

      {/* QR Code Box */}
      <div className="card-box" style={{ textAlign: 'center', padding: '1.5rem' }}>
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '0.5rem', marginBottom: '0.25rem' }}>
          <h3 className="card-box-title">QR Code de Acesso</h3>
          <span className="badge-pill">Dinamico</span>
        </div>
        <p className="card-box-subtitle" style={{ marginBottom: '1.25rem' }}>
          Atualizado automaticamente para segurança contra prints de tela.
        </p>

        <div
          ref={qrRef}
          style={{
            display: 'flex',
            justifyContent: 'center',
            background: '#ffffff',
            padding: '1rem',
            borderRadius: 'var(--radius-md)',
            maxWidth: 220,
            margin: '0 auto 1.25rem',
            boxShadow: 'var(--shadow-glow)',
          }}
        />

        <div style={{ display: 'flex', gap: '0.75rem', flexDirection: 'column' }}>
          <button className="btn-secondary" onClick={onRefreshUserData}>
            🔄 Renovar Token do QR Code
          </button>
          <button className="btn-primary" onClick={() => onNavigate('comprar')}>
            + Adicionar Créditos / Tickets
          </button>
        </div>
      </div>
    </div>
  );
};
