import React, { useEffect, useState } from 'react';
import { ScreenName, Usuario } from '../types';

interface HomeScreenProps {
  usuario: Usuario | null;
  dataHoraAtual: string;
  saudacaoAtual: string;
  onNavigate: (screen: ScreenName) => void;
}

export const HomeScreen: React.FC<HomeScreenProps> = ({
  usuario,
  dataHoraAtual,
  saudacaoAtual,
  onNavigate,
}) => {
  const [liveDateTime, setLiveDateTime] = useState(dataHoraAtual);

  useEffect(() => {
    const updateTime = () => {
      const agora = new Date();
      const dias = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
      const meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
      const diaSemana = dias[agora.getDay()];
      const dia = String(agora.getDate()).padStart(2, '0');
      const mes = meses[agora.getMonth()];
      const ano = agora.getFullYear();
      const hora = String(agora.getHours()).padStart(2, '0');
      const min = String(agora.getMinutes()).padStart(2, '0');
      setLiveDateTime(`${diaSemana}, ${dia} de ${mes} de ${ano} às ${hora}:${min}`);
    };

    updateTime();
    const interval = setInterval(updateTime, 1000);
    return () => clearInterval(interval);
  }, [dataHoraAtual]);

  const saldo = usuario?.saldo ?? 0.0;
  const ticketsAtivos = usuario?.tickets_ativos ?? Math.floor(saldo / 5.0);
  const primeiroNome = usuario?.primeiro_nome || 'Estudante';

  return (
    <div>
      {/* Greeting Header */}
      <div className="mobile-greeting">
        <div className="mobile-greeting-title">
          {saudacaoAtual || 'Boa tarde'}, {primeiroNome}!
        </div>
        <div className="mobile-greeting-date">{liveDateTime}</div>
      </div>

      {/* Stats Grid */}
      <div className="stats-grid">
        <div className="stat-card">
          <div className="stat-header">
            <span className="stat-label">SALDO</span>
            <div className="stat-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                <line x1="2" y1="10" x2="22" y2="10"></line>
              </svg>
            </div>
          </div>
          <div className="stat-value">R$ {saldo.toFixed(2).replace('.', ',')}</div>
          <div className="stat-subtext">em créditos RU</div>
        </div>

        <div className="stat-card">
          <div className="stat-header">
            <span className="stat-label">TICKETS ATIVOS</span>
            <div className="stat-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M15 5v2"></path>
                <path d="M15 11v2"></path>
                <path d="M15 17v2"></path>
                <path d="M5 5h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4V7a2 2 0 0 1 2-2z"></path>
              </svg>
            </div>
          </div>
          <div className="stat-value">{ticketsAtivos}</div>
          <div className="stat-subtext">prontos p/ uso</div>
        </div>

        <div className="stat-card">
          <div className="stat-header">
            <span className="stat-label">REFEIÇÕES/MÊS</span>
            <div className="stat-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path>
                <path d="M15 2v16"></path>
                <path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path>
                <path d="M9 2v20"></path>
              </svg>
            </div>
          </div>
          <div className="stat-value">14</div>
          <div className="stat-subtext">refeições no RU</div>
        </div>

        <div className="stat-card">
          <div className="stat-header">
            <span className="stat-label">PREÇO TICKET</span>
            <div className="stat-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M12 6v12M16 10H8.5a2.5 2.5 0 0 1 0-5H12"></path>
              </svg>
            </div>
          </div>
          <div className="stat-value">R$ 5,00</div>
          <div className="stat-subtext">subsidiado IFMG</div>
        </div>
      </div>

      {/* QR Code Action Quick Card */}
      <div className="card-box" style={{ background: 'linear-gradient(135deg, rgba(13,40,24,0.95), rgba(4,20,13,0.95))' }}>
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '0.75rem' }}>
          <div>
            <h3 className="card-box-title">QR Code de Acesso Dinâmico</h3>
            <div className="card-box-subtitle">Catraca do Refeitório IFMG</div>
          </div>
          <span className="badge-pill">🔒 Anti-fraude</span>
        </div>
        <p style={{ fontSize: '0.8rem', color: 'var(--text-muted)', marginBottom: '1rem' }}>
          Gere seu token temporário para aproximação rápida no leitor da catraca.
        </p>
        <button className="btn-primary" onClick={() => onNavigate('saldo')}>
          📱 Abrir QR Code da Catraca
        </button>
      </div>

      {/* Quick Action Grid */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '0.75rem', marginBottom: '1.25rem' }}>
        <button className="btn-secondary" onClick={() => onNavigate('comprar')}>
          💳 Comprar Tickets
        </button>
        <button className="btn-secondary" onClick={() => onNavigate('cardapio')}>
          🍽️ Ver Cardápio
        </button>
      </div>

      {/* Chart Card */}
      <div className="card-box">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '0.75rem' }}>
          <div>
            <h3 className="card-box-title">Refeições por Semana</h3>
            <div className="card-box-subtitle">Frequência no refeitório</div>
          </div>
          <span className="badge-pill">+14% este mês</span>
        </div>

        <div style={{ height: 120, width: '100%' }}>
          <svg width="100%" height="100%" viewBox="0 0 500 150" preserveAspectRatio="none">
            <defs>
              <linearGradient id="chartGradMobile" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stopColor="#10b981" stopOpacity="0.4" />
                <stop offset="100%" stopColor="#10b981" stopOpacity="0.0" />
              </linearGradient>
            </defs>
            <path d="M 30,95 Q 160,25 280,75 T 470,30 L 470,140 L 30,140 Z" fill="url(#chartGradMobile)" />
            <path d="M 30,95 Q 160,25 280,75 T 470,30" fill="none" stroke="#10b981" strokeWidth="3" />
          </svg>
        </div>
      </div>
    </div>
  );
};
