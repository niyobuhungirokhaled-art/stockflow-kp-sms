import React from 'react';
import { DoorClosed, UserCheck, ShieldCheck, CheckCircle2, Check, X, Clock, ChevronRight } from 'lucide-react';

export default function ReservationStepper({
  activeStep = 'room',
  approvalStatus = 'pending',
  selectedRoom = null,
  bookingData = null,
  onNavigate = null
}) {
  const normStatus = (approvalStatus || '').toLowerCase();
  const isApproved = ['approved', 'confirmed', 'checked_in'].includes(normStatus);
  const isRejected = ['rejected', 'cancelled'].includes(normStatus);

  const steps = [
    {
      id: 'room',
      number: 1,
      label: 'Room',
      icon: DoorClosed,
      targetScreen: 'reserve'
    },
    {
      id: 'guest',
      number: 2,
      label: 'Guest Details',
      icon: UserCheck,
      targetScreen: 'reservationDetails'
    },
    {
      id: 'approval',
      number: 3,
      label: 'Approval',
      icon: ShieldCheck,
      targetScreen: 'confirmation'
    },
    {
      id: 'confirmation',
      number: 4,
      label: 'Confirmation',
      icon: CheckCircle2,
      targetScreen: 'confirmation'
    }
  ];

  const getStepInfo = (stepId) => {
    if (stepId === 'room') {
      if (activeStep === 'room') {
        return { state: 'active', isClickable: true };
      }
      return { state: 'completed', isClickable: true };
    }

    if (stepId === 'guest') {
      if (activeStep === 'room') {
        return { state: selectedRoom ? 'unlocked' : 'locked', isClickable: !!selectedRoom };
      }
      if (activeStep === 'guest') {
        return { state: 'active', isClickable: true };
      }
      return { state: 'completed', isClickable: true };
    }

    if (stepId === 'approval') {
      if (activeStep === 'room' || activeStep === 'guest') {
        return { state: 'locked', isClickable: false };
      }
      if (isRejected) {
        return { state: 'rejected', isClickable: true };
      }
      if (isApproved) {
        return { state: 'completed', isClickable: true };
      }
      return { state: 'pending', isClickable: true };
    }

    if (stepId === 'confirmation') {
      if (isApproved) {
        if (activeStep === 'confirmation') return { state: 'active', isClickable: true };
        return { state: 'unlocked', isClickable: true };
      }
      return { state: 'locked', isClickable: false };
    }

    return { state: 'locked', isClickable: false };
  };

  const handleStepClick = (step, info) => {
    if (info.isClickable && onNavigate && step.targetScreen) {
      if (step.id === 'room' && activeStep !== 'room') {
        onNavigate('reserve');
      } else if (step.id === 'guest' && activeStep !== 'guest' && selectedRoom) {
        onNavigate('reservationDetails');
      } else if ((step.id === 'approval' || step.id === 'confirmation') && activeStep !== 'confirmation') {
        onNavigate('confirmation');
      }
    }
  };

  return (
    <div className="dark-glass-card reservation-stepper-container" style={{
      padding: '16px 24px',
      borderRadius: '20px',
      backgroundColor: '#ffffff',
      border: '1px solid #e2e8f0',
      boxShadow: '0 4px 20px rgba(0, 0, 0, 0.04)',
      marginBottom: '12px'
    }}>
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '12px', flexWrap: 'wrap' }}>
        {steps.map((step, idx) => {
          const info = getStepInfo(step.id);
          const isLast = idx === steps.length - 1;

          // Color & Badge Styling based on state
          let circleBg = '#f8fafc';
          let circleBorder = '1px solid #cbd5e1';
          let circleColor = '#64748b';
          let circleShadow = 'none';
          let textColor = '#64748b';
          let badgeLabel = null;
          let badgeColor = '#64748b';
          let StatusIcon = null;

          if (info.state === 'completed') {
            circleBg = '#ecfdf5';
            circleBorder = '1px solid #10b981';
            circleColor = '#059669';
            textColor = '#0f172a';
            StatusIcon = Check;
          } else if (info.state === 'active') {
            circleBg = '#0f172a';
            circleBorder = '2px solid #0f172a';
            circleColor = '#ffffff';
            circleShadow = '0 0 0 3px rgba(212, 175, 55, 0.35), 0 4px 12px rgba(15, 23, 42, 0.2)';
            textColor = '#0f172a';
            badgeLabel = 'ACTIVE';
            badgeColor = '#b88d2d';
          } else if (info.state === 'pending') {
            circleBg = '#fffbeb';
            circleBorder = '2px solid #f59e0b';
            circleColor = '#d97706';
            textColor = '#d97706';
            badgeLabel = 'PENDING';
            badgeColor = '#d97706';
            StatusIcon = Clock;
          } else if (info.state === 'rejected') {
            circleBg = '#fef2f2';
            circleBorder = '2px solid #ef4444';
            circleColor = '#dc2626';
            textColor = '#dc2626';
            badgeLabel = 'REJECTED';
            badgeColor = '#dc2626';
            StatusIcon = X;
          } else if (info.state === 'unlocked') {
            circleBg = '#ffffff';
            circleBorder = '1.5px solid #0f172a';
            circleColor = '#0f172a';
            textColor = '#334155';
          }

          return (
            <React.Fragment key={step.id}>
              <div
                onClick={() => handleStepClick(step, info)}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: '12px',
                  cursor: info.isClickable ? 'pointer' : 'not-allowed',
                  opacity: info.state === 'locked' ? 0.45 : 1,
                  transition: 'all 0.25s ease',
                  padding: '6px 12px',
                  borderRadius: '14px',
                  backgroundColor: info.state === 'active' ? 'rgba(248, 250, 252, 0.8)' : 'transparent'
                }}
                className={`stepper-item-btn ${info.state}`}
                title={info.isClickable ? `Click to view ${step.label}` : `${step.label} is locked`}
              >
                {/* Number / Status Circle */}
                <div style={{
                  width: '36px',
                  height: '36px',
                  borderRadius: '50%',
                  backgroundColor: circleBg,
                  border: circleBorder,
                  boxShadow: circleShadow,
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: circleColor,
                  fontWeight: 800,
                  fontSize: '14px',
                  flexShrink: 0,
                  transition: 'all 0.25s ease'
                }}>
                  {StatusIcon ? <StatusIcon size={18} strokeWidth={2.5} /> : step.number}
                </div>

                {/* Step Label */}
                <div style={{ display: 'flex', flexDirection: 'column' }}>
                  <span style={{
                    fontSize: '14px',
                    fontWeight: info.state === 'active' || info.state === 'pending' || info.state === 'completed' ? 800 : 600,
                    color: textColor,
                    lineHeight: 1.2,
                    whiteSpace: 'nowrap'
                  }}>
                    {step.label}
                  </span>
                  {badgeLabel && (
                    <span style={{
                      fontSize: '9px',
                      fontWeight: 800,
                      textTransform: 'uppercase',
                      letterSpacing: '0.8px',
                      color: badgeColor,
                      marginTop: '2px'
                    }}>
                      {badgeLabel}
                    </span>
                  )}
                </div>
              </div>

              {/* Connector between steps */}
              {!isLast && (
                <div style={{
                  display: 'flex',
                  alignItems: 'center',
                  color: info.state === 'completed' ? '#10b981' : '#cbd5e1',
                  margin: '0 2px'
                }}>
                  <ChevronRight size={18} strokeWidth={2} />
                </div>
              )}
            </React.Fragment>
          );
        })}
      </div>
    </div>
  );
}

