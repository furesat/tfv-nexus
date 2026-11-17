#!/usr/bin/env python3
"""Portable staged QA decision contract smoke tests. Not runtime browser verification."""

def verdict(stage, issues, evidence):
    urgent = any(i['severity'] in ('P0','P1') and i['status']=='OPEN' for i in issues)
    if stage == 'FIRST_PASS':
        return 'BLOCKED' if urgent else 'PROMISING_FIRST_PASS'
    if stage == 'RELEASE_GATE':
        needs={'responsive','mobile_fixed_cta','svg_accessibility','locale_initialization','form_flow','typography','content_truth','editability'}
        checks=evidence.get('checks', {})
        shots=evidence.get('screenshots', [])
        complete=(bool(evidence.get('browser_run_id')) and needs==set(checks)
                  and all(x=='PASS' for x in checks.values())
                  and any(x <= 375 for x in shots) and any(x >= 1024 for x in shots))
        return 'READY_FOR_OWNER_APPROVAL' if complete and not urgent else 'BLOCKED'
    return 'ITERATE'

if __name__=='__main__':
    p2=[{'severity':'P2','status':'OPEN'}]
    assert verdict('FIRST_PASS',p2,{})=='PROMISING_FIRST_PASS'
    assert verdict('FIRST_PASS',[{'severity':'P1','status':'OPEN'}],{})=='BLOCKED'
    assert verdict('RELEASE_GATE',p2,{})=='BLOCKED'
    checks={x:'PASS' for x in ('responsive','mobile_fixed_cta','svg_accessibility','locale_initialization','form_flow','typography','content_truth','editability')}
    evidence={'checks':checks,'browser_run_id':'verified-run','screenshots':[375,1440]}
    assert verdict('RELEASE_GATE',p2,evidence)=='READY_FOR_OWNER_APPROVAL'
    assert verdict('RELEASE_GATE',[{'severity':'P0','status':'OPEN'}],evidence)=='BLOCKED'
    assert verdict('RELEASE_GATE',p2,dict(evidence,screenshots=[1440]))=='BLOCKED'
    assert verdict('RELEASE_GATE',p2,dict(evidence,browser_run_id=None))=='BLOCKED'
    print('visual QA stage contract smoke checks: 7 passed (not browser tests)')
