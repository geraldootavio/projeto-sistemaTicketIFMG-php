import React from 'react';
import { HistoricoItem } from '../types';

interface HistoricoScreenProps {
  historico: HistoricoItem[];
}

export const HistoricoScreen: React.FC<HistoricoScreenProps> = ({ historico }) => {
  return (
    <div>
      <div className="mobile-greeting">
        <h2 className="mobile-greeting-title">Histórico de Transações</h2>
        <div className="mobile-greeting-date">Extrato de recargas e consumo no refeitório</div>
      </div>

      <div className="card-box">
        {historico && historico.length > 0 ? (
          <div>
            {historico.map((item) => {
              const isCompra = item.tipo === 'compra';
              const valNum = typeof item.valor === 'number' ? item.valor : parseFloat(item.valor);
              const valorFmt = isCompra
                ? `+R$ ${valNum.toFixed(2).replace('.', ',')}`
                : `R$ ${valNum.toFixed(2).replace('.', ',')}`;

              return (
                <div className="trans-item" key={item.id}>
                  <div style={{ flex: 1 }}>
                    <div className="trans-title">{item.descricao}</div>
                    <div className="trans-date">
                      {new Date(item.data_hora).toLocaleString('pt-BR', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                      })}
                    </div>
                  </div>
                  <div className={`trans-val ${isCompra ? 'compra' : 'consumo'}`}>
                    {valorFmt}
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <div style={{ textAlign: 'center', padding: '2rem 1rem', color: 'var(--text-muted)' }}>
            Nenhuma movimentação cadastrada até o momento.
          </div>
        )}
      </div>
    </div>
  );
};
