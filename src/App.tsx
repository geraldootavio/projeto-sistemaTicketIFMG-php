import React, { useEffect, useState } from 'react';
import './css/estilo_mobile.css';
import { Cardapio, HistoricoItem, ScreenName, Usuario } from './types';

// Import Screens from src/Screens/
import { CadastroScreen } from './Screens/CadastroScreen';
import { CardapioScreen } from './Screens/CardapioScreen';
import { ComprarScreen } from './Screens/ComprarScreen';
import { HistoricoScreen } from './Screens/HistoricoScreen';
import { HomeScreen } from './Screens/HomeScreen';
import { LoginScreen } from './Screens/LoginScreen';
import { PesquisaScreen } from './Screens/PesquisaScreen';
import { SaldoScreen } from './Screens/SaldoScreen';

export const App: React.FC = () => {
  const [activeScreen, setActiveScreen] = useState<ScreenName>('home');
  const [usuario, setUsuario] = useState<Usuario | null>(null);
  const [cardapio, setCardapio] = useState<Cardapio | null>(null);
  const [historico, setHistorico] = useState<HistoricoItem[]>([]);
  const [dataHoraAtual, setDataHoraAtual] = useState<string>('');
  const [saudacaoAtual, setSaudacaoAtual] = useState<string>('');
  const [loading, setLoading] = useState<boolean>(true);

  const fetchPainelData = async () => {
    try {
      const res = await fetch('api/painel.php');
      const data = await res.json();

      if (data.status === 'sucesso' && data.usuario) {
        setUsuario(data.usuario);
        setCardapio(data.cardapio_hoje || null);
        setHistorico(data.historico || []);
        setDataHoraAtual(data.data_hora_atual || '');
        setSaudacaoAtual(data.saudacao_atual || '');
      }
    } catch (err) {
      console.error('Erro ao carregar dados do painel:', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchPainelData();
  }, []);

  const handleLogout = async () => {
    try {
      await fetch('api/auth.php?action=logout');
    } catch (e) {}
    setUsuario(null);
    setActiveScreen('login');
  };

  const handleCompraSucesso = (novoSaldo: number, ticketsAtivos: number) => {
    if (usuario) {
      setUsuario({
        ...usuario,
        saldo: novoSaldo,
        tickets_ativos: ticketsAtivos,
      });
    }
    fetchPainelData();
  };

  const isAuthScreen = activeScreen === 'login' || activeScreen === 'cadastro';

  return (
    <div className="mobile-app-wrapper">
      {/* Top Mobile Header */}
      <header className="mobile-header">
        <div className="mobile-header-brand">
          <div className="mobile-logo-badge">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
              <path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path>
              <path d="M15 2v16"></path>
              <path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path>
              <path d="M9 2v20"></path>
            </svg>
          </div>
          <div>
            <div className="mobile-brand-title">RU IFMG</div>
            <div className="mobile-brand-sub">Ouro Preto</div>
          </div>
        </div>

        {usuario && !isAuthScreen && (
          <div style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
            <div className="user-pill">
              <div className="user-avatar-small">{usuario.iniciais || 'U'}</div>
              <span className="user-pill-name">{usuario.primeiro_nome}</span>
            </div>
            <button
              onClick={handleLogout}
              title="Sair"
              style={{
                background: 'rgba(239,68,68,0.15)',
                border: '1px solid rgba(239,68,68,0.3)',
                color: '#fca5a5',
                borderRadius: '50%',
                width: 32,
                height: 32,
                cursor: 'pointer',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontWeight: 'bold',
              }}
            >
              ✕
            </button>
          </div>
        )}
      </header>

      {/* Main Content Area rendering Active Screen from src/Screens/ */}
      <main className="mobile-content">
        {loading ? (
          <div style={{ textAlign: 'center', padding: '3rem 1rem', color: 'var(--text-muted)' }}>
            Carregando aplicativo...
          </div>
        ) : (
          <>
            {activeScreen === 'login' && (
              <LoginScreen
                onNavigate={setActiveScreen}
                onLoginSuccess={(u) => {
                  setUsuario(u);
                  fetchPainelData();
                }}
              />
            )}

            {activeScreen === 'cadastro' && <CadastroScreen onNavigate={setActiveScreen} />}

            {activeScreen === 'home' && (
              <HomeScreen
                usuario={usuario}
                dataHoraAtual={dataHoraAtual}
                saudacaoAtual={saudacaoAtual}
                onNavigate={setActiveScreen}
              />
            )}

            {activeScreen === 'cardapio' && (
              <CardapioScreen cardapio={cardapio} dataHoraAtual={dataHoraAtual} />
            )}

            {activeScreen === 'comprar' && (
              <ComprarScreen onCompraSucesso={handleCompraSucesso} />
            )}

            {activeScreen === 'saldo' && (
              <SaldoScreen
                usuario={usuario}
                onNavigate={setActiveScreen}
                onRefreshUserData={fetchPainelData}
              />
            )}

            {activeScreen === 'historico' && <HistoricoScreen historico={historico} />}

            {activeScreen === 'pesquisa' && <PesquisaScreen onNavigate={setActiveScreen} />}
          </>
        )}
      </main>

      {/* Fixed Bottom Navigation Bar for Mobile */}
      {!isAuthScreen && (
        <nav className="mobile-bottom-nav">
          <button
            className={`nav-item ${activeScreen === 'home' ? 'active' : ''}`}
            onClick={() => setActiveScreen('home')}
          >
            <svg viewBox="0 0 24 24" fill="none" strokeWidth="2">
              <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            Início
          </button>

          <button
            className={`nav-item ${activeScreen === 'cardapio' ? 'active' : ''}`}
            onClick={() => setActiveScreen('cardapio')}
          >
            <svg viewBox="0 0 24 24" fill="none" strokeWidth="2">
              <path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path>
              <path d="M15 2v16"></path>
              <path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path>
              <path d="M9 2v20"></path>
            </svg>
            Cardápio
          </button>

          <button
            className={`nav-item ${activeScreen === 'comprar' ? 'active' : ''}`}
            onClick={() => setActiveScreen('comprar')}
          >
            <svg viewBox="0 0 24 24" fill="none" strokeWidth="2">
              <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
              <line x1="1" y1="10" x2="23" y2="10"></line>
            </svg>
            Comprar
          </button>

          <button
            className={`nav-item ${activeScreen === 'saldo' ? 'active' : ''}`}
            onClick={() => setActiveScreen('saldo')}
          >
            <svg viewBox="0 0 24 24" fill="none" strokeWidth="2">
              <rect x="3" y="3" width="7" height="7"></rect>
              <rect x="14" y="3" width="7" height="7"></rect>
              <rect x="14" y="14" width="7" height="7"></rect>
              <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
            QR / Saldo
          </button>

          <button
            className={`nav-item ${activeScreen === 'historico' ? 'active' : ''}`}
            onClick={() => setActiveScreen('historico')}
          >
            <svg viewBox="0 0 24 24" fill="none" strokeWidth="2">
              <line x1="8" y1="6" x2="21" y2="6"></line>
              <line x1="8" y1="12" x2="21" y2="12"></line>
              <line x1="8" y1="18" x2="21" y2="18"></line>
              <line x1="3" y1="6" x2="3.01" y2="6"></line>
              <line x1="3" y1="12" x2="3.01" y2="12"></line>
              <line x1="3" y1="18" x2="3.01" y2="18"></line>
            </svg>
            Histórico
          </button>
        </nav>
      )}
    </div>
  );
};
